#!/bin/bash
# HTTP-level checks against a running server (default http://127.0.0.1:8080) using the demo seed data.
B=${1:-http://127.0.0.1:8080}; J=/tmp/jar; pass=0; fail=0
ok(){ if [ "$2" = "1" ]; then pass=$((pass+1)); echo "  [PASS] $1"; else fail=$((fail+1)); echo "  [FAIL] $1  $3"; fi; }
tok(){ curl -s -b $1 -c $1 "$B${2:-/login}" | grep -o 'name="_token" value="[^"]*"' | head -1 | sed 's/.*value="//;s/"//'; }
code(){ curl -s -o /dev/null -w '%{http_code}' "$@"; }
login(){ rm -f $1; T=$(tok $1 /login); curl -s -o /dev/null -b $1 -c $1 -d "_token=$T&email=$2&password=Layalina@123" $B/login; }
fut(){ date -d "+$1 days" +%F; }
echo "Role-based access"
rm -f $J; ok "guest redirected from /account to login" $([ "$(code -b $J $B/account)" = 302 ] && echo 1 || echo 0)
login $J customer@layalina.test
ok "customer reaches /account" $([ "$(code -b $J $B/account)" = 200 ] && echo 1 || echo 0)
ok "customer gets 403 on /admin" $([ "$(code -b $J $B/admin)" = 403 ] && echo 1 || echo 0)
ok "customer gets 403 on /hotel-admin" $([ "$(code -b $J $B/hotel-admin/hotels)" = 403 ] && echo 1 || echo 0)
ok "IDOR: customer cannot open another customer's booking (404)" $([ "$(code -b $J $B/account/bookings/4)" = 404 ] && echo 1 || echo 0)
ok "customer can open own booking" $([ "$(code -b $J $B/account/bookings/1)" = 200 ] && echo 1 || echo 0)
echo "CSRF"
ok "POST without CSRF token is rejected (redirect, no booking)" $([ "$(code -b $J -d 'room_id=1&check_in=2027-01-01&check_out=2027-01-03&guests=2' $B/booking)" = 302 ] && echo 1 || echo 0)
echo "Booking + payment over AJAX (JSON envelope)"
T=$(tok $J /hotels/1)
R=$(curl -s -b $J -c $J -H 'X-Requested-With: XMLHttpRequest' -d "_token=$T&room_id=1&check_in=$(fut 70)&check_out=$(fut 73)&guests=2" $B/booking)
echo "    $R"
ok "booking returns success JSON with redirect to payment" $(echo "$R" | grep -q '"success":true' && echo "$R" | grep -q '/payment/' && echo 1 || echo 0)
BID=$(echo "$R" | grep -o 'booking_id":[0-9]*' | grep -o '[0-9]*$')
ok "payment page renders with countdown" $(curl -s -b $J $B/payment/$BID | grep -q 'data-countdown=' && echo 1 || echo 0)
R=$(curl -s -b $J -H 'X-Requested-With: XMLHttpRequest' -d "_token=$T&method=CARD&outcome=failure" $B/payment/$BID); echo "    $R"
ok "simulated failure returns success:false + retry flag" $(echo "$R" | grep -q '"success":false' && echo "$R" | grep -q 'retry' && echo 1 || echo 0)
R=$(curl -s -b $J -H 'X-Requested-With: XMLHttpRequest' -d "_token=$T&method=WALLET&outcome=success" $B/payment/$BID); echo "    $R"
ok "retry with success confirms the booking" $(echo "$R" | grep -q '"success":true' && echo 1 || echo 0)
R=$(curl -s -b $J -H 'X-Requested-With: XMLHttpRequest' -d "_token=$T&method=WALLET&outcome=success" $B/payment/$BID); echo "    $R"
ok "paying again is rejected with a friendly message" $(echo "$R" | grep -q '"success":false' && echo 1 || echo 0)
R=$(curl -s -b $J -H 'X-Requested-With: XMLHttpRequest' -d "_token=$T&room_id=1&check_in=$(fut 5)&check_out=$(fut 3)&guests=2" $B/booking); echo "    $R"
ok "invalid dates -> 422 JSON with field error" $(echo "$R" | grep -q 'check_out' && echo 1 || echo 0)
ok "no stack trace / SQL leaked in errors" $(echo "$R" | grep -qiE 'PDO|SQLSTATE|Stack trace|\.php' && echo 0 || echo 1)
echo "Language / RTL"
ok "Arabic switch sets dir=rtl" $(curl -s -b $J -c $J -L $B/lang/ar | grep -q 'dir="rtl"' && echo 1 || echo 0)
ok "Arabic text rendered" $(curl -s -b $J $B/ | grep -q 'اكتشف مصر' && echo 1 || echo 0)
curl -s -b $J -c $J -o /dev/null -L $B/lang/en
echo "Hotel administrator"
login $J hotel1@layalina.test
ok "hotel admin reaches own dashboard" $([ "$(code -b $J $B/hotel-admin)" = 200 ] && echo 1 || echo 0)
ok "hotel admin 403 on hotel owned by another admin" $([ "$(code -b $J $B/hotel-admin/hotels/5/edit)" = 403 ] && echo 1 || echo 0)
ok "hotel admin 403 on filtering bookings by foreign hotel" $([ "$(code -b $J "$B/hotel-admin/bookings?hotel_id=9")" = 403 ] && echo 1 || echo 0)
ok "hotel admin 403 on /admin" $([ "$(code -b $J $B/admin)" = 403 ] && echo 1 || echo 0)
echo "dummy" > /tmp/evil.txt; T=$(tok $J /hotel-admin/hotels/1/edit)
R=$(curl -s -b $J -c $J -L -e "$B/hotel-admin/hotels/1/edit" -F "_token=$T" -F "image=@/tmp/evil.txt;filename=evil.jpg;type=image/jpeg" $B/hotel-admin/hotels/1/images)
ok "upload of a fake .jpg (text file) is rejected" $(echo "$R" | grep -q 'Only JPG, PNG or WebP' && echo 1 || echo 0)
cp database/tools/../../public/assets/images/logo.svg /tmp/x.svg
R=$(curl -s -b $J -c $J -L -e "$B/hotel-admin/hotels/1/edit" -F "_token=$T" -F "image=@/tmp/x.svg;filename=x.svg;type=image/svg+xml" $B/hotel-admin/hotels/1/images)
ok "SVG upload (XSS vector) is rejected" $(echo "$R" | grep -q 'Only JPG, PNG or WebP' && echo 1 || echo 0)
echo "System administrator"
login $J admin@layalina.test
for p in /admin /admin/users?role=CUSTOMER /admin/users?role=HOTEL_ADMIN /admin/assignments /admin/bookings /admin/payments /hotel-admin/hotels /hotel-admin/hotels/5/edit /hotel-admin/hotels/5/rooms /hotel-admin/rooms/13/availability /hotel-admin/bookings /admin/users/create; do ok "admin GET $p" $([ "$(code -b $J "$B$p")" = 200 ] && echo 1 || echo 0); done
ok "admin cannot deactivate own account" $(curl -s -b $J -c $J -L -d "_token=$(tok $J /admin/users?role=CUSTOMER)&active=0" $B/admin/users/1/toggle | grep -q 'cannot deactivate your own' && echo 1 || echo 0)
echo; echo "$pass passed, $fail failed"; [ $fail -eq 0 ]
