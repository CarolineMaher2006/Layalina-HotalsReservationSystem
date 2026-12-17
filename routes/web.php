<?php
use App\Controllers\{AdminController, AuthController, BookingController, CustomerController, HomeController, HotelAdminController, HotelController, LangController, MediaController, PaymentController};
use App\Core\Router;

return static function (Router $r): void {
    // ----- public -----
    $r->get('/', [HomeController::class, 'index']);
    $r->get('/hotels', [HotelController::class, 'search']);
    $r->get('/hotels/{id}', [HotelController::class, 'show']);
    $r->get('/api/rooms/{id}/quote', [HotelController::class, 'quote']);
    $r->get('/compare', [HotelController::class, 'compareView']);
    $r->post('/compare/add', [HotelController::class, 'compareAdd']);
    $r->post('/compare/remove', [HotelController::class, 'compareRemove']);
    $r->post('/compare/clear', [HotelController::class, 'compareClear']);
    $r->get('/media/{id}', [MediaController::class, 'show']);
    $r->get('/lang/{code}', [LangController::class, 'switch']);

    // ----- auth -----
    $r->get('/login', [AuthController::class, 'loginForm']);
    $r->post('/login', [AuthController::class, 'login']);
    $r->get('/register', [AuthController::class, 'registerForm']);
    $r->post('/register', [AuthController::class, 'register']);
    $r->group(['auth'], function (Router $r) {
        $r->post('/logout', [AuthController::class, 'logout']);
    });

    // ----- customer -----
    $r->group(['role:CUSTOMER'], function (Router $r) {
        $r->get('/account', [CustomerController::class, 'dashboard']);
        $r->get('/account/bookings', [CustomerController::class, 'bookings']);
        $r->get('/account/bookings/{id}', [CustomerController::class, 'show']);
        $r->post('/account/bookings/{id}/cancel', [CustomerController::class, 'cancel']);
        $r->get('/account/profile', [CustomerController::class, 'profile']);
        $r->post('/account/profile', [CustomerController::class, 'updateProfile']);
        $r->get('/account/notifications', [CustomerController::class, 'notifications']);
        $r->post('/booking', [BookingController::class, 'store']);
        $r->get('/payment/{id}', [PaymentController::class, 'show']);
        $r->post('/payment/{id}', [PaymentController::class, 'pay']);
    });

    // ----- hotel administrator (own hotels) + system administrator (all hotels) -----
    $r->group(['role:HOTEL_ADMIN,SYSTEM_ADMIN'], function (Router $r) {
        $c = HotelAdminController::class;
        $r->get('/hotel-admin', [$c, 'dashboard']);
        $r->get('/hotel-admin/hotels', [$c, 'hotels']);
        $r->get('/hotel-admin/hotels/create', [$c, 'createForm']);
        $r->post('/hotel-admin/hotels', [$c, 'store']);
        $r->get('/hotel-admin/hotels/{id}/edit', [$c, 'edit']);
        $r->post('/hotel-admin/hotels/{id}/update', [$c, 'update']);
        $r->post('/hotel-admin/hotels/{id}/toggle', [$c, 'toggle']);
        $r->post('/hotel-admin/hotels/{id}/images', [$c, 'addImage']);
        $r->post('/hotel-admin/hotels/{id}/images/{imageId}/delete', [$c, 'removeImage']);
        $r->post('/hotel-admin/hotels/{id}/images/{imageId}/cover', [$c, 'cover']);
        $r->get('/hotel-admin/hotels/{id}/rooms', [$c, 'rooms']);
        $r->get('/hotel-admin/hotels/{id}/rooms/create', [$c, 'roomCreateForm']);
        $r->post('/hotel-admin/hotels/{id}/rooms', [$c, 'roomStore']);
        $r->get('/hotel-admin/rooms/{id}/edit', [$c, 'roomEdit']);
        $r->post('/hotel-admin/rooms/{id}/update', [$c, 'roomUpdate']);
        $r->post('/hotel-admin/rooms/{id}/toggle', [$c, 'roomToggle']);
        $r->post('/hotel-admin/rooms/{id}/delete', [$c, 'roomDelete']);
        $r->post('/hotel-admin/rooms/{id}/images', [$c, 'roomAddImage']);
        $r->post('/hotel-admin/rooms/{id}/images/{imageId}/delete', [$c, 'roomRemoveImage']);
        $r->get('/hotel-admin/rooms/{id}/availability', [$c, 'availability']);
        $r->post('/hotel-admin/rooms/{id}/availability', [$c, 'addBlock']);
        $r->post('/hotel-admin/rooms/{id}/availability/{blockId}/delete', [$c, 'deleteBlock']);
        $r->get('/hotel-admin/bookings', [$c, 'bookingList']);
    });

    // ----- system administrator -----
    $r->group(['role:SYSTEM_ADMIN'], function (Router $r) {
        $c = AdminController::class;
        $r->get('/admin', [$c, 'dashboard']);
        $r->get('/admin/users', [$c, 'users']);
        $r->get('/admin/users/create', [$c, 'userForm']);
        $r->post('/admin/users', [$c, 'userStore']);
        $r->get('/admin/users/{id}/edit', [$c, 'userForm']);
        $r->post('/admin/users/{id}/update', [$c, 'userUpdate']);
        $r->post('/admin/users/{id}/toggle', [$c, 'userToggle']);
        $r->get('/admin/assignments', [$c, 'assignments']);
        $r->post('/admin/assignments', [$c, 'assign']);
        $r->post('/admin/assignments/remove', [$c, 'unassign']);
        $r->get('/admin/bookings', [$c, 'bookings']);
        $r->get('/admin/payments', [$c, 'payments']);
    });
};
