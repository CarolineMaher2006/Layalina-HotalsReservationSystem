<?php
declare(strict_types=1);
namespace App\Controllers;

use App\Core\{Request, Response, View};
use App\Services\{AdminService, BookingService, HotelManagementService};
use App\Validators\{BlockValidator, HotelValidator, RoomValidator};

/** Hotel management. Reachable by HOTEL_ADMIN (own hotels) and SYSTEM_ADMIN; ownership is enforced in the service. */
final class HotelAdminController extends BaseController
{
    public function __construct(View $view, private HotelManagementService $mgmt, private BookingService $bookings, private AdminService $admin)
    {
        parent::__construct($view);
    }

    public function dashboard(Request $r): Response
    {
        return $this->render('hotel-admin/dashboard', $this->mgmt->dashboard($this->user()));
    }

    public function hotels(Request $r): Response
    {
        return $this->render('hotel-admin/hotels', ['hotels' => $this->mgmt->managedHotels($this->user())]);
    }

    public function createForm(Request $r): Response
    {
        $isSys = $this->user()['role'] === 'SYSTEM_ADMIN';
        return $this->render('hotel-admin/hotel_form', $this->mgmt->formOptions() + [
            'hotel' => null, 'admins' => $isSys ? $this->admin->assignmentData()['admins'] : [],
        ]);
    }

    public function store(Request $r): Response
    {
        $d = (new HotelValidator())->validate($r->allPost());
        $id = $this->mgmt->createHotel($this->user(), $d, (array)$r->post('facilities', []));
        if ($this->user()['role'] === 'SYSTEM_ADMIN' && (int)$r->post('admin_id')) {
            $this->admin->assign((int)$r->post('admin_id'), $id);
        }
        return $this->done($r, 'Hotel created. Now add photos and room types.', "/hotel-admin/hotels/$id/edit");
    }

    public function edit(Request $r): Response
    {
        return $this->render('hotel-admin/hotel_form', $this->mgmt->formOptions() + ['hotel' => $this->mgmt->hotelForEdit($this->user(), $this->id($r)), 'admins' => []]);
    }

    public function update(Request $r): Response
    {
        $id = $this->id($r);
        $d = (new HotelValidator())->validate($r->allPost());
        $this->mgmt->updateHotel($this->user(), $id, $d, (array)$r->post('facilities', []));
        return $this->done($r, 'Hotel information updated.', "/hotel-admin/hotels/$id/edit");
    }

    public function toggle(Request $r): Response
    {
        $id = $this->id($r);
        $active = (bool)$r->post('active');
        $this->mgmt->setHotelActive($this->user(), $id, $active);
        return $this->done($r, $active ? 'Hotel is now visible to customers.' : 'Hotel deactivated and hidden from customers.', '/hotel-admin/hotels', $active ? 'success' : 'info');
    }

    public function addImage(Request $r): Response
    {
        $id = $this->id($r);
        $this->mgmt->addHotelImage($this->user(), $id, $r->file('image'));
        return $this->done($r, 'Photo uploaded.', "/hotel-admin/hotels/$id/edit");
    }

    public function removeImage(Request $r): Response
    {
        $id = $this->id($r);
        $this->mgmt->removeHotelImage($this->user(), $id, $this->id($r, 'imageId'));
        return $this->done($r, 'Photo removed.', "/hotel-admin/hotels/$id/edit", 'info');
    }

    public function cover(Request $r): Response
    {
        $id = $this->id($r);
        $this->mgmt->makeCover($this->user(), $id, $this->id($r, 'imageId'));
        return $this->done($r, 'Cover photo updated.', "/hotel-admin/hotels/$id/edit");
    }

    // ----- rooms -----
    public function rooms(Request $r): Response
    {
        return $this->render('hotel-admin/rooms', $this->mgmt->roomsForHotel($this->user(), $this->id($r)));
    }

    public function roomCreateForm(Request $r): Response
    {
        $data = $this->mgmt->roomsForHotel($this->user(), $this->id($r));
        return $this->render('hotel-admin/room_form', ['hotel' => $data['hotel'], 'room' => null]);
    }

    public function roomStore(Request $r): Response
    {
        $hid = $this->id($r);
        $d = (new RoomValidator())->validate($r->allPost());
        $rid = $this->mgmt->createRoom($this->user(), $hid, $d);
        return $this->done($r, 'Room type created. You can now add photos.', "/hotel-admin/rooms/$rid/edit");
    }

    public function roomEdit(Request $r): Response
    {
        $room = $this->mgmt->roomForEdit($this->user(), $this->id($r));
        return $this->render('hotel-admin/room_form', ['room' => $room, 'hotel' => $this->mgmt->authorizeHotel($this->user(), (int)$room['hotel_id'])]);
    }

    public function roomUpdate(Request $r): Response
    {
        $id = $this->id($r);
        $d = (new RoomValidator())->validate($r->allPost());
        $this->mgmt->updateRoom($this->user(), $id, $d);
        return $this->done($r, 'Room details updated.', "/hotel-admin/rooms/$id/edit");
    }

    public function roomToggle(Request $r): Response
    {
        $id = $this->id($r);
        $active = (bool)$r->post('active');
        $room = $this->mgmt->roomForEdit($this->user(), $id);
        $this->mgmt->setRoomActive($this->user(), $id, $active);
        return $this->done($r, $active ? 'Room type is on sale again.' : 'Room type withdrawn from sale.', "/hotel-admin/hotels/{$room['hotel_id']}/rooms", 'info');
    }

    public function roomDelete(Request $r): Response
    {
        $id = $this->id($r);
        $room = $this->mgmt->roomForEdit($this->user(), $id);
        $res = $this->mgmt->deleteRoom($this->user(), $id);
        return $this->done($r, $res === 'deleted' ? 'Room type deleted.' : 'This room type has booking history, so it was deactivated instead of deleted.', "/hotel-admin/hotels/{$room['hotel_id']}/rooms", 'info');
    }

    public function roomAddImage(Request $r): Response
    {
        $id = $this->id($r);
        $this->mgmt->addRoomImage($this->user(), $id, $r->file('image'));
        return $this->done($r, 'Photo uploaded.', "/hotel-admin/rooms/$id/edit");
    }

    public function roomRemoveImage(Request $r): Response
    {
        $id = $this->id($r);
        $this->mgmt->removeRoomImage($this->user(), $id, $this->id($r, 'imageId'));
        return $this->done($r, 'Photo removed.', "/hotel-admin/rooms/$id/edit", 'info');
    }

    // ----- availability -----
    public function availability(Request $r): Response
    {
        return $this->render('hotel-admin/availability', $this->mgmt->availabilityOverview($this->user(), $this->id($r)));
    }

    public function addBlock(Request $r): Response
    {
        $id = $this->id($r);
        $d = (new BlockValidator())->validate($r->allPost());
        $this->mgmt->addBlock($this->user(), $id, $d);
        return $this->done($r, 'Availability updated.', "/hotel-admin/rooms/$id/availability");
    }

    public function deleteBlock(Request $r): Response
    {
        $id = $this->id($r);
        $this->mgmt->deleteBlock($this->user(), $id, $this->id($r, 'blockId'));
        return $this->done($r, 'Block removed — those rooms are on sale again.', "/hotel-admin/rooms/$id/availability", 'info');
    }

    // ----- bookings (view-only, SRS U13) -----
    public function bookingList(Request $r): Response
    {
        $u = $this->user();
        $hotelId = (int)$r->query('hotel_id');
        if ($hotelId) {
            $this->mgmt->authorizeHotel($u, $hotelId); // 403 for someone else's hotel
        }
        $filters = ['status' => (string)$r->query('status'), 'q' => trim((string)$r->query('q')), 'hotel_id' => $hotelId ?: null];
        $page = max(1, (int)$r->query('page', 1));
        [$rows, $total] = $this->bookings->listForHotels($this->mgmt->managedHotelIds($u), $filters, $page);
        return $this->render('hotel-admin/bookings', ['rows' => $rows, 'total' => $total, 'page' => $page, 'perPage' => 10, 'hotels' => $this->mgmt->managedHotels($u)]);
    }
}
