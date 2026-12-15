<?php

namespace Database\Seeders;

use App\Models\Artist;
use App\Models\Category;
use App\Models\Discount;
use App\Models\Event;
use App\Models\Order;
use App\Models\OrganizerProfile;
use App\Models\Seat;
use App\Models\Ticket;
use App\Models\TicketType;
use App\Models\User;
use App\Models\Venue;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DemoEventsSeeder extends Seeder
{
    public function run(): void
    {
        $organizers = $this->ensureOrganizers();
        $primaryOrganizer = $organizers['organizer1'];
        $categories = $this->ensureCategories();
        $venues = $this->ensureVenues();
        $artists = $this->ensureArtists();
        $catalog = self::artistCatalog();

        $isDec15PrepWindow = now()->between('2026-12-14 00:00:00', '2026-12-15 23:59:59');

        $eventsSpec = [
            // 0. Đóng cổng ngay hôm nay (14/12) & sáng sớm 15/12
            [
                'organizer' => 'organizer5',
                'slug' => 'late-night-chill-session-14-15',
                'title' => 'Late Night Chill Session 2026',
                'description' => "Đêm nhạc acoustic khép lại ngày hội âm nhạc.\nCổng đặt vé trực tuyến đã đóng 24 giờ trước giờ diễn.",
                'poster_image' => $catalog['vu']['concert_poster'],
                'event_date' => $isDec15PrepWindow ? now()->setDate(2026, 12, 15)->setTime(7, 30, 0) : now()->addHours(10),
                'event_type' => 'standing',
                'status' => 'approved',
                'category_id' => $categories['indie-acoustic']->id,
                'venue_id' => $venues['nha-hat-lon']->id,
                'artist_id' => $artists['vu']->id,
                'tiers' => [
                    ['name' => 'Acoustic Zone', 'price' => 450000, 'total' => 100, 'remaining' => 100],
                ],
            ],

            // 1. Đã đóng cổng vào ngày 15/12 (Trước 24h) - Standing
            [
                'organizer' => 'organizer2',
                'slug' => 'countdown-warm-up-edm-night-2026',
                'title' => 'Countdown Warm-Up EDM Night 2026',
                'description' => "Đêm nhạc điện tử mở màn mùa lễ hội với hệ thống âm thanh ánh sáng chuẩn quốc tế.\nSự kiện diễn ra lúc 22:30 ngày 15/12 nên suốt ngày 15/12 cổng đặt vé trực tuyến đã tự động đóng trước 24h.",
                'poster_image' => $catalog['2pillz']['concert_poster'],
                'event_date' => $isDec15PrepWindow ? now()->setDate(2026, 12, 15)->setTime(22, 30, 0) : now()->addHours(14),
                'event_type' => 'standing',
                'status' => 'approved',
                'category_id' => $categories['edm-festival']->id,
                'venue_id' => $venues['van-phuc']->id,
                'artist_id' => $artists['2pillz']->id,
                'tiers' => [
                    ['name' => 'GA Wave Zone', 'price' => 550000, 'total' => 200, 'remaining' => 200],
                    ['name' => 'VIP Deck Standing', 'price' => 1100000, 'total' => 80, 'remaining' => 80],
                ],
            ],

            // 2. Đã đóng cổng vào ngày 15/12 (Trước 24h) - Seated
            [
                'organizer' => 'organizer3',
                'slug' => 'dem-nhac-thinh-phong-hoa-mi-toc-nau-acoustic',
                'title' => 'Đêm Nhạc Thính Phòng: Họa Mi Tóc Nâu Acoustic',
                'description' => "Đêm nhạc ấm cúng tại Nhà Hát Lớn với dàn nhạc giao hưởng.\nDiễn ra sáng 16/12 nên trong ngày 15/12 đã bước vào khung đóng cổng bán vé online trước 24h.",
                'poster_image' => $catalog['my-tam']['concert_poster'],
                'event_date' => $isDec15PrepWindow ? now()->setDate(2026, 12, 16)->setTime(7, 30, 0) : now()->addHours(18),
                'event_type' => 'seated',
                'status' => 'approved',
                'category_id' => $categories['indie-acoustic']->id,
                'venue_id' => $venues['nha-hat-lon']->id,
                'artist_id' => $artists['my-tam']->id,
                'zones' => [
                    ['name' => 'Khu VIP Tầng 1', 'zone_code' => 'A', 'price' => 2200000, 'rows' => 2, 'seats_per_row' => 8, 'booked_count' => 10],
                    ['name' => 'Khán Đài B', 'zone_code' => 'B', 'price' => 1350000, 'rows' => 2, 'seats_per_row' => 10, 'booked_count' => 14],
                    ['name' => 'Lô Ghế Ban Công Tầng 2', 'zone_code' => 'L', 'price' => 1650000, 'rows' => 3, 'seats_per_row' => 8, 'booked_count' => 12],
                    ['name' => 'Khu Phổ Thông Tầng 2', 'zone_code' => 'P', 'price' => 850000, 'rows' => 4, 'seats_per_row' => 10, 'booked_count' => 20],
                ],
            ],

            // 3. Sắp hết hạn đặt vé trong ngày 15/12 (còn trong ngưỡng 24h-48h) - Seated, sắp cháy vé
            [
                'slug' => 'my-tam-tri-am-encore-sap-dong-cong',
                'title' => 'Mỹ Tâm - Tri Âm Encore',
                'description' => "Đêm diễn Tri Âm đặc biệt tri ân khán giả thủ đô.\nLưu ý: Hệ thống sẽ tự động đóng cổng đặt vé trong ít giờ tới (24h trước giờ diễn). Nhanh tay chọn những ghế đẹp cuối cùng!",
                'poster_image' => $catalog['my-tam']['concert_poster'],
                'event_date' => $isDec15PrepWindow ? now()->setDate(2026, 12, 16)->setTime(20, 0, 0) : now()->addHours(30),
                'event_type' => 'seated',
                'status' => 'approved',
                'category_id' => $categories['pop-music']->id,
                'venue_id' => $venues['tthn']->id,
                'artist_id' => $artists['my-tam']->id,
                'zones' => [
                    ['name' => 'SVIP Tri Âm', 'zone_code' => 'VIP', 'price' => 2500000, 'rows' => 2, 'seats_per_row' => 6, 'booked_count' => 9],
                    ['name' => 'Khu Vàng (Standard)', 'zone_code' => 'G', 'price' => 1200000, 'rows' => 2, 'seats_per_row' => 8, 'booked_count' => 11],
                    ['name' => 'Khu Đỏ Trung Tâm', 'zone_code' => 'R', 'price' => 1850000, 'rows' => 3, 'seats_per_row' => 8, 'booked_count' => 19],
                    ['name' => 'Khu Xanh Balcony', 'zone_code' => 'X', 'price' => 750000, 'rows' => 5, 'seats_per_row' => 8, 'booked_count' => 34],
                ],
            ],

            // 4. Sắp hết hạn đặt vé suốt cả ngày 15/12 - Standing, còn rất ít vé
            [
                'organizer' => 'organizer2',
                'slug' => 'tlinh-ai-live-experience-sap-dong-cong',
                'title' => 'tlinh: Ái Live Experience',
                'description' => "Sân khấu 360 độ đầy mê hoặc cùng những bản hit triệu view.\nCổng bán vé sắp đóng trước giờ G 24 tiếng và chỉ còn số lượng vé đứng giới hạn!",
                'poster_image' => $catalog['tlinh']['concert_poster'],
                'event_date' => $isDec15PrepWindow ? now()->setDate(2026, 12, 17)->setTime(7, 30, 0) : now()->addHours(38),
                'event_type' => 'standing',
                'status' => 'approved',
                'category_id' => $categories['rap-hip-hop']->id,
                'venue_id' => $venues['phu-tho']->id,
                'artist_id' => $artists['tlinh']->id,
                'tiers' => [
                    ['name' => 'Fanzone Đứng (Ái Pass)', 'price' => 890000, 'total' => 100, 'remaining' => 100],
                    ['name' => 'GA Standard', 'price' => 590000, 'total' => 150, 'remaining' => 150],
                ],
            ],

            // 5. Còn hạn bình thường (6 ngày nữa) - Seated
            [
                'organizer' => 'organizer5',
                'slug' => 'chillies-tren-nhung-dam-may-concert-tour',
                'title' => 'Chillies: Trên Những Đám Mây Concert Tour',
                'description' => "Hòa mình vào không gian Pop-Rock và Indie bồng bềnh cùng Chillies Band.\nKhán giả có thể chọn chính xác vị trí ghế ngồi theo khu và dãy ngay trong modal đặt vé.",
                'poster_image' => $catalog['chillies']['concert_poster'],
                'event_date' => now()->addDays(6)->setTime(19, 30),
                'event_type' => 'seated',
                'status' => 'approved',
                'category_id' => $categories['indie-acoustic']->id,
                'venue_id' => $venues['tthn']->id,
                'artist_id' => $artists['chillies']->id,
                'zones' => [
                    ['name' => 'Front Row Sky', 'zone_code' => 'F', 'price' => 2300000, 'rows' => 2, 'seats_per_row' => 8, 'booked_count' => 0],
                    ['name' => 'SVIP Cloud Zone', 'zone_code' => 'C', 'price' => 1800000, 'rows' => 3, 'seats_per_row' => 8, 'booked_count' => 2],
                    ['name' => 'CAT 1 Balcony', 'zone_code' => 'D', 'price' => 950000, 'rows' => 4, 'seats_per_row' => 10, 'booked_count' => 0],
                    ['name' => 'CAT 2 Phổ Thông', 'zone_code' => 'E', 'price' => 650000, 'rows' => 5, 'seats_per_row' => 10, 'booked_count' => 0],
                ],
            ],

            // 6. Còn hạn bình thường (11 ngày nữa) - Standing tại Đà Nẵng
            [
                'organizer' => 'organizer4',
                'slug' => 'danang-sunset-indie-fest-2026',
                'title' => 'Danang Sunset Indie Fest 2026',
                'description' => "Đại tiệc âm nhạc bên bờ sông Hàn quy tụ các ban nhạc Indie và ca sĩ trẻ được yêu thích nhất.\nThoải mái chọn hạng vé đứng từ Early Bird đến VIP Lounge.",
                'poster_image' => $catalog['phuong-my-chi']['concert_poster'],
                'event_date' => now()->addDays(11)->setTime(17, 30),
                'event_type' => 'standing',
                'status' => 'approved',
                'category_id' => $categories['indie-acoustic']->id,
                'venue_id' => $venues['tien-son']->id,
                'artist_id' => $artists['phuong-my-chi']->id,
                'tiers' => [
                    ['name' => 'Early Bird GA', 'price' => 450000, 'total' => 120, 'remaining' => 120],
                    ['name' => 'GA Standard', 'price' => 650000, 'total' => 250, 'remaining' => 250],
                    ['name' => 'VIP Lounge Standing', 'price' => 1250000, 'total' => 60, 'remaining' => 60],
                ],
            ],

            // 7. Còn hạn bình thường (16 ngày nữa) - Seated lớn
            [
                'slug' => 'son-tung-mtp-sky-symphony-gala',
                'title' => 'Sơn Tùng M-TP - Sky Symphony Gala',
                'description' => 'Sự kết hợp độc đáo giữa những bản hit V-Pop đình đám và phong cách phối khí giao hưởng hoành tráng tại SVĐ Mỹ Đình.',
                'poster_image' => $catalog['son-tung']['concert_poster'],
                'event_date' => now()->addDays(16)->setTime(20, 00),
                'event_type' => 'seated',
                'status' => 'approved',
                'category_id' => $categories['pop-music']->id,
                'venue_id' => $venues['my-dinh']->id,
                'artist_id' => $artists['son-tung']->id,
                'zones' => [
                    ['name' => 'VVIP Hoàng Gia', 'zone_code' => 'V', 'price' => 4500000, 'rows' => 2, 'seats_per_row' => 8, 'booked_count' => 0],
                    ['name' => 'Sky VIP Diamond', 'zone_code' => 'S', 'price' => 3200000, 'rows' => 3, 'seats_per_row' => 10, 'booked_count' => 4],
                    ['name' => 'Sky Standard', 'zone_code' => 'K', 'price' => 1400000, 'rows' => 4, 'seats_per_row' => 10, 'booked_count' => 0],
                    ['name' => 'Khán Đài Cánh Trái', 'zone_code' => 'L', 'price' => 1100000, 'rows' => 5, 'seats_per_row' => 10, 'booked_count' => 0],
                    ['name' => 'Khán Đài Sky Phổ Thông', 'zone_code' => 'P', 'price' => 690000, 'rows' => 6, 'seats_per_row' => 10, 'booked_count' => 0],
                ],
            ],

            // 8. Còn hạn nhưng ĐÃ HẾT VÉ (Sold Out) - Standing
            [
                'organizer' => 'organizer2',
                'slug' => 'rap-viet-all-star-reunion-sold-out',
                'title' => 'Rap Việt All-Star Reunion 2026',
                'description' => "Đêm hội ngộ bùng nổ của các rapper hàng đầu.\nToàn bộ các hạng vé đã được khán giả đặt hết 100% chỉ sau 15 phút mở bán.",
                'poster_image' => $catalog['binz']['concert_poster'],
                'event_date' => now()->addDays(21)->setTime(19, 30),
                'event_type' => 'standing',
                'status' => 'approved',
                'category_id' => $categories['rap-hip-hop']->id,
                'venue_id' => $venues['phu-tho']->id,
                'artist_id' => $artists['binz']->id,
                'tiers' => [
                    ['name' => 'Fanzone Hip-Hop', 'price' => 950000, 'total' => 40, 'remaining' => 40],
                    ['name' => 'GA Standing', 'price' => 600000, 'total' => 80, 'remaining' => 80],
                ],
            ],

            // 9. Còn lâu mới đóng (55 ngày nữa) - Seated
            [
                'organizer' => 'organizer3',
                'slug' => 'soobin-all-rounder-arena-tour-2027',
                'title' => 'SOOBIN: All-Rounder Arena Tour 2027',
                'description' => "Tour diễn quy mô Arena mở màn năm mới 2027 của SOOBIN.\nThời gian mở bán còn rất dài với đầy đủ 3 phân khu ghế ngồi Diamond, Platinum và Gold.",
                'poster_image' => $catalog['soobin']['concert_poster'],
                'event_date' => now()->addDays(55)->setTime(19, 30),
                'event_type' => 'seated',
                'status' => 'approved',
                'category_id' => $categories['pop-music']->id,
                'venue_id' => $venues['my-dinh']->id,
                'artist_id' => $artists['soobin']->id,
                'zones' => [
                    ['name' => 'Diamond Front Row', 'zone_code' => 'D', 'price' => 2800000, 'rows' => 3, 'seats_per_row' => 10, 'booked_count' => 0],
                    ['name' => 'Platinum Zone', 'zone_code' => 'P', 'price' => 1600000, 'rows' => 3, 'seats_per_row' => 10, 'booked_count' => 0],
                    ['name' => 'Gold Zone', 'zone_code' => 'G', 'price' => 900000, 'rows' => 4, 'seats_per_row' => 10, 'booked_count' => 0],
                    ['name' => 'Silver Center', 'zone_code' => 'S', 'price' => 700000, 'rows' => 5, 'seats_per_row' => 10, 'booked_count' => 0],
                    ['name' => 'Bronze Upper Tier', 'zone_code' => 'B', 'price' => 490000, 'rows' => 6, 'seats_per_row' => 10, 'booked_count' => 0],
                ],
            ],

            // 10. Còn lâu mới đóng (95 ngày nữa) - Standing
            [
                'organizer' => 'organizer4',
                'slug' => 'ravolution-electronic-odyssey-2027',
                'title' => 'Ravolution Electronic Odyssey 2027',
                'description' => "Lễ hội EDM ngoài trời lớn nhất đầu năm 2027 tại Vạn Phúc City.\nMở bán sớm giai đoạn Early Bird với nhiều ưu đãi hấp dẫn.",
                'poster_image' => $catalog['2pillz']['concert_poster'],
                'event_date' => now()->addDays(95)->setTime(18, 00),
                'event_type' => 'standing',
                'status' => 'approved',
                'category_id' => $categories['edm-festival']->id,
                'venue_id' => $venues['van-phuc']->id,
                'artist_id' => $artists['2pillz']->id,
                'tiers' => [
                    ['name' => 'Super Early Bird GA', 'price' => 600000, 'total' => 500, 'remaining' => 500],
                    ['name' => 'GA Festival Pass', 'price' => 900000, 'total' => 800, 'remaining' => 800],
                    ['name' => 'VVIP Standing Skybox', 'price' => 2200000, 'total' => 120, 'remaining' => 120],
                ],
            ],

            // 11. Còn lâu mới đóng (135 ngày nữa) - Standing
            [
                'organizer' => 'organizer5',
                'slug' => 'den-vau-dong-am-summer-camp-2027',
                'title' => 'Đen Vâu - Đồng Âm Summer Camp 2027',
                'description' => "Đêm nhạc mùa hè giữa không gian mở kết nối hàng nghìn Đồng Âm.\nCổng bán vé mở dài hạn cho đến trước giờ diễn 24 giờ.",
                'poster_image' => $catalog['den-vau']['concert_poster'],
                'event_date' => now()->addDays(135)->setTime(19, 00),
                'event_type' => 'standing',
                'status' => 'approved',
                'category_id' => $categories['rap-hip-hop']->id,
                'venue_id' => $venues['tien-son']->id,
                'artist_id' => $artists['den-vau']->id,
                'tiers' => [
                    ['name' => 'Khu Cắm Trại Đứng', 'price' => 550000, 'total' => 400, 'remaining' => 400],
                    ['name' => 'Fanzone Gần Sân Khấu', 'price' => 950000, 'total' => 200, 'remaining' => 200],
                ],
            ],

            // 12. Đã kết thúc (Quá hạn -6 ngày) - Seated
            [
                'slug' => 'acoustic-dem-dong-ha-noi-da-ket-thuc',
                'title' => 'Acoustic Đêm Đông Hà Nội',
                'description' => "Đêm nhạc mùa đông đầy cảm xúc đã diễn ra thành công rực rỡ.\nTự động ẩn khỏi danh sách đang mở bán trên trang chủ và hiển thị trạng thái Đã kết thúc.",
                'poster_image' => $catalog['ha-anh-tuan']['concert_poster'],
                'event_date' => now()->subDays(6)->setTime(20, 00),
                'event_type' => 'seated',
                'status' => 'approved',
                'category_id' => $categories['indie-acoustic']->id,
                'venue_id' => $venues['nha-hat-lon']->id,
                'artist_id' => $artists['ha-anh-tuan']->id,
                'zones' => [
                    ['name' => 'Khu VIP Ấm Áp', 'zone_code' => 'W', 'price' => 1200000, 'rows' => 2, 'seats_per_row' => 8, 'booked_count' => 16],
                ],
            ],

            // 13. Chờ Admin duyệt (pending) - Seated
            [
                'organizer' => 'organizer3',
                'slug' => 'buc-tuong-30-nam-rock-viet-cho-duyet',
                'title' => 'Bức Tường: 30 Năm Rock Việt',
                'description' => "Đêm nhạc kỷ niệm hành trình 30 năm rực lửa của ban nhạc Rock huyền thoại Bức Tường.\nSự kiện đang ở trạng thái chờ Quản trị viên phê duyệt để lên sóng.",
                'poster_image' => $catalog['buc-tuong']['concert_poster'],
                'event_date' => now()->addDays(35)->setTime(19, 00),
                'event_type' => 'seated',
                'status' => 'pending',
                'category_id' => $categories['rock-metal']->id,
                'venue_id' => $venues['my-dinh']->id,
                'artist_id' => $artists['buc-tuong']->id,
                'zones' => [
                    ['name' => 'Rock Pit Zone', 'zone_code' => 'R', 'price' => 1100000, 'rows' => 3, 'seats_per_row' => 8, 'booked_count' => 0],
                    ['name' => 'Khu Lửa Đỏ', 'zone_code' => 'F', 'price' => 850000, 'rows' => 4, 'seats_per_row' => 8, 'booked_count' => 0],
                    ['name' => 'Khán Đài Rock', 'zone_code' => 'B', 'price' => 520000, 'rows' => 5, 'seats_per_row' => 10, 'booked_count' => 0],
                ],
            ],

            // 14. Chờ Admin duyệt (pending) - Standing
            [
                'organizer' => 'organizer2',
                'slug' => 'underground-cypher-night-2027-cho-duyet',
                'title' => 'Underground Cypher Night 2027',
                'description' => "Sân chơi Hip-Hop kết nối cộng đồng Beatbox, Freestyle và DJ trẻ tại TP.HCM.\nĐang chờ Admin kiểm duyệt nội dung trước khi mở bán.",
                'poster_image' => $catalog['binz']['concert_poster'],
                'event_date' => now()->addDays(24)->setTime(20, 30),
                'event_type' => 'standing',
                'status' => 'pending',
                'category_id' => $categories['rap-hip-hop']->id,
                'venue_id' => $venues['phu-tho']->id,
                'artist_id' => $artists['binz']->id,
                'tiers' => [
                    ['name' => 'Cypher Pass', 'price' => 350000, 'total' => 250, 'remaining' => 250],
                ],
            ],

            // 15. Bị từ chối (rejected) kèm lý do
            [
                'organizer' => 'organizer5',
                'slug' => 'midnight-rooftop-party-rejected',
                'title' => 'Midnight Rooftop Party 2027',
                'description' => 'Sự kiện âm nhạc ngoài trời phiên bản giới hạn.',
                'poster_image' => $catalog['dong-nhi']['concert_poster'],
                'event_date' => now()->addDays(29)->setTime(21, 00),
                'event_type' => 'standing',
                'status' => 'rejected',
                'admin_rejection_reason' => 'Vui lòng cập nhật ảnh poster độ phân giải cao hơn và bổ sung đầy đủ mô tả lịch trình nghệ sĩ.',
                'category_id' => $categories['edm-festival']->id,
                'venue_id' => $venues['van-phuc']->id,
                'artist_id' => $artists['dong-nhi']->id,
                'tiers' => [
                    ['name' => 'Standard Rooftop', 'price' => 450000, 'total' => 100, 'remaining' => 100],
                ],
            ],

            // 16. Đã hủy (cancelled) - cho Admin filter tab "Đã hủy"
            [
                'organizer' => 'organizer4',
                'slug' => 'neon-wave-festival-cancelled',
                'title' => 'Neon Wave Festival',
                'description' => 'Sự kiện bị hủy do điều kiện thời tiết và đã được hệ thống hoàn tiền 100% về ví khách hàng.',
                'poster_image' => $catalog['noo-phuoc-thinh']['concert_poster'],
                'event_date' => now()->addDays(19)->setTime(19, 30),
                'event_type' => 'standing',
                'status' => 'cancelled',
                'category_id' => $categories['edm-festival']->id,
                'venue_id' => $venues['van-phuc']->id,
                'artist_id' => $artists['noo-phuoc-thinh']->id,
                'tiers' => [
                    ['name' => 'Wave Pass', 'price' => 700000, 'total' => 150, 'remaining' => 150],
                ],
            ],

            // 17. Đang mở bán nhưng CHƯA BÁN ĐƯỢC VÉ NÀO (Seated, organizer1) - dùng test sửa sơ đồ & bảo trì
            [
                'organizer' => 'organizer1',
                'slug' => 'ha-noi-symphony-night-2027',
                'title' => 'Hà Nội Symphony Night 2027',
                'description' => "Đêm nhạc giao hưởng đương đại kết hợp ánh sáng nghệ thuật tại Nhà Hát Lớn.\nSự kiện đang mở bán rộng rãi và còn đầy đủ 100% vị trí ghế đẹp.",
                'poster_image' => $catalog['ha-anh-tuan']['concert_poster'],
                'event_date' => now()->addDays(18)->setTime(20, 00),
                'event_type' => 'seated',
                'status' => 'approved',
                'category_id' => $categories['pop-music']->id,
                'venue_id' => $venues['nha-hat-lon']->id,
                'artist_id' => $artists['ha-anh-tuan']->id,
                'zones' => [
                    ['name' => 'VIP Giao Hưởng', 'zone_code' => 'V', 'price' => 1900000, 'rows' => 2, 'seats_per_row' => 8],
                    ['name' => 'Khán Đài Standard', 'zone_code' => 'B', 'price' => 950000, 'rows' => 4, 'seats_per_row' => 10],
                ],
            ],

            // 18. Đang mở bán nhưng CHƯA BÁN ĐƯỢC VÉ NÀO (Seated, organizer4)
            [
                'organizer' => 'organizer4',
                'slug' => 'saigon-indie-unplugged-2027',
                'title' => 'Saigon Indie Acoustic Unplugged 2027',
                'description' => "Không gian âm nhạc mộc mạc không kịch bản cùng Vũ.\nVừa lên kệ mở bán với hai phân khu ghế ngồi trung tâm.",
                'poster_image' => $catalog['vu']['concert_poster'],
                'event_date' => now()->addDays(62)->setTime(19, 30),
                'event_type' => 'seated',
                'status' => 'approved',
                'category_id' => $categories['indie-acoustic']->id,
                'venue_id' => $venues['tthn']->id,
                'artist_id' => $artists['vu']->id,
                'zones' => [
                    ['name' => 'Acoustic Front', 'zone_code' => 'A', 'price' => 1250000, 'rows' => 2, 'seats_per_row' => 8],
                    ['name' => 'Acoustic Balcony', 'zone_code' => 'B', 'price' => 750000, 'rows' => 4, 'seats_per_row' => 8],
                ],
            ],

            // 19. Đang mở bán nhưng CHƯA BÁN ĐƯỢC VÉ NÀO (Standing, organizer2)
            [
                'organizer' => 'organizer2',
                'slug' => 'saigon-electro-midnight-2027',
                'title' => 'Saigon Electro Midnight 2027',
                'description' => 'Đêm nhạc điện tử chuẩn quốc tế vừa chính thức mở cổng bán vé Early Bird.',
                'poster_image' => $catalog['hoang-thuy-linh']['concert_poster'],
                'event_date' => now()->addDays(65)->setTime(21, 00),
                'event_type' => 'standing',
                'status' => 'approved',
                'category_id' => $categories['edm-festival']->id,
                'venue_id' => $venues['van-phuc']->id,
                'artist_id' => $artists['hoang-thuy-linh']->id,
                'tiers' => [
                    ['name' => 'Early Bird GA', 'price' => 490000, 'total' => 100, 'remaining' => 100],
                    ['name' => 'VIP Stage Deck', 'price' => 990000, 'total' => 50, 'remaining' => 50],
                ],
            ],
        ];

        $createdEventsBySlug = [];
        foreach ($eventsSpec as $spec) {
            $owner = $organizers[$spec['organizer'] ?? 'organizer1'] ?? $primaryOrganizer;

            $existing = Event::where('slug', $spec['slug'])->first();
            if ($existing) {
                $existingUpdate = [
                    'organizer_id' => $owner->id,
                    'artist_id' => $spec['artist_id'],
                    'title' => $spec['title'],
                    'event_date' => $spec['event_date'],
                    'description' => $spec['description'],
                ];
                if (empty($existing->poster_image) || str_starts_with($existing->poster_image, 'http') || str_starts_with($existing->poster_image, 'images/')) {
                    $existingUpdate['poster_image'] = $spec['poster_image'];
                }
                $existing->update($existingUpdate);

                if ($spec['event_type'] === 'seated') {
                    foreach ($spec['zones'] as $zone) {
                        $zoneExists = TicketType::where('event_id', $existing->id)
                            ->where('zone_code', $zone['zone_code'])
                            ->exists();

                        if (! $zoneExists) {
                            $this->createSeatedZone($existing, $zone);
                        }
                    }
                }

                $createdEventsBySlug[$spec['slug']] = $existing;

                continue;
            }

            $event = Event::create([
                'organizer_id' => $owner->id,
                'category_id' => $spec['category_id'],
                'venue_id' => $spec['venue_id'],
                'artist_id' => $spec['artist_id'],
                'title' => $spec['title'],
                'slug' => $spec['slug'],
                'description' => $spec['description'],
                'poster_image' => $spec['poster_image'],
                'event_date' => $spec['event_date'],
                'event_type' => $spec['event_type'],
                'status' => $spec['status'],
                'is_featured' => false,
                'admin_rejection_reason' => $spec['admin_rejection_reason'] ?? null,
            ]);

            if ($spec['event_type'] === 'seated') {
                foreach ($spec['zones'] as $zone) {
                    $this->createSeatedZone($event, $zone);
                }
            } else {
                foreach ($spec['tiers'] as $tier) {
                    TicketType::create([
                        'event_id' => $event->id,
                        'name' => $tier['name'],
                        'zone_code' => null,
                        'price' => $tier['price'],
                        'total_quantity' => $tier['total'],
                        'remaining_quantity' => $tier['remaining'],
                    ]);
                }
            }

            $createdEventsBySlug[$spec['slug']] = $event;
        }

        // Also ensure flagship seated concert from DatabaseSeeder has rich extra seat zones/rows
        $anhTraiEvent = Event::where('slug', 'anh-trai-say-hi-live-concert-2026')->first();
        if ($anhTraiEvent) {
            $extraZones = [
                ['name' => 'Khu SVIP Sân Khấu', 'zone_code' => 'S', 'price' => 2400000, 'rows' => 2, 'seats_per_row' => 8, 'booked_count' => 0],
                ['name' => 'Khán Đài C (Skyview)', 'zone_code' => 'C', 'price' => 550000, 'rows' => 5, 'seats_per_row' => 10, 'booked_count' => 0],
                ['name' => 'Lầu Trên Balcony', 'zone_code' => 'L', 'price' => 420000, 'rows' => 6, 'seats_per_row' => 8, 'booked_count' => 0],
            ];
            foreach ($extraZones as $zone) {
                $exists = TicketType::where('event_id', $anhTraiEvent->id)
                    ->where('zone_code', $zone['zone_code'])
                    ->exists();
                if (! $exists) {
                    $this->createSeatedZone($anhTraiEvent, $zone);
                }
            }
        }

        // Seed sample active discount coupons matching event owners & global TEST..TEST10 showcase codes
        $admin = $this->ensureAdmin();
        $chilliesEvent = $createdEventsBySlug['chillies-tren-nhung-dam-may-concert-tour'] ?? null;

        $globalTestCodes = array_merge(
            ['TEST'],
            array_map(static fn (int $i): string => "TEST{$i}", range(2, 10))
        );

        foreach ($globalTestCodes as $globalCode) {
            Discount::updateOrCreate(
                ['code' => $globalCode],
                [
                    'organizer_id' => $admin->id,
                    'event_id' => null,
                    'discount_percent' => 20,
                    'discount_type' => 'sponsor',
                    'is_active' => true,
                ]
            );
        }

        Discount::firstOrCreate(
            ['code' => 'MEGATIX20'],
            [
                'organizer_id' => $primaryOrganizer->id,
                'event_id' => null,
                'discount_percent' => 20,
                'discount_type' => 'sponsor',
                'is_active' => true,
            ]
        );

        Discount::firstOrCreate(
            ['code' => 'WELCOME10'],
            [
                'organizer_id' => $primaryOrganizer->id,
                'event_id' => null,
                'discount_percent' => 10,
                'discount_type' => 'first_time',
                'is_active' => true,
            ]
        );

        if ($chilliesEvent) {
            Discount::updateOrCreate(
                ['code' => 'CHILLIES15'],
                [
                    'organizer_id' => $chilliesEvent->organizer_id,
                    'event_id' => $chilliesEvent->id,
                    'discount_percent' => 15,
                    'discount_type' => 'min_tickets',
                    'is_active' => true,
                ]
            );
        }

        // Seed realistic paid orders & tickets matching diverse sales tiers
        $this->seedDiverseRealSales();
    }

    private function createSeatedZone(Event $event, array $zone): void
    {
        $total = $zone['rows'] * $zone['seats_per_row'];

        $ticketType = TicketType::create([
            'event_id' => $event->id,
            'name' => $zone['name'],
            'zone_code' => $zone['zone_code'],
            'price' => $zone['price'],
            'total_quantity' => $total,
            'remaining_quantity' => $total,
        ]);

        $seats = [];
        $now = now();
        for ($row = 1; $row <= $zone['rows']; $row++) {
            for ($seat = 1; $seat <= $zone['seats_per_row']; $seat++) {
                $pad = str_pad((string) $seat, 2, '0', STR_PAD_LEFT);
                $seats[] = [
                    'event_id' => $event->id,
                    'ticket_type_id' => $ticketType->id,
                    'row_number' => $row,
                    'seat_number' => $seat,
                    'seat_code' => "{$zone['zone_code']}-{$row}-{$pad}",
                    'status' => 'available',
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
        }

        Seat::insert($seats);
    }

    private function seedDiverseRealSales(): void
    {
        $customers = $this->ensureCustomers();
        $primaryCustomer = $customers[0];

        // Clean any legacy non-customer buyer orders (e.g. organizer test order)
        Order::whereHas('user', fn ($q) => $q->where('role', '!=', 'customer'))
            ->get()
            ->each(function ($order) use ($primaryCustomer) {
                $order->update(['user_id' => $primaryCustomer->id]);
                Ticket::where('order_id', $order->id)->update(['user_id' => $primaryCustomer->id]);
            });

        // Normalize Rap Viet ticket tiers when it has 0 real paid orders so target 120 marks 100% sold out cleanly
        $rapViet = Event::where('slug', 'rap-viet-all-star-reunion-sold-out')->first();
        if ($rapViet && ! $rapViet->orders()->where('status', 'paid')->exists()) {
            $rapViet->ticketTypes()->delete();
            TicketType::create([
                'event_id' => $rapViet->id,
                'name' => 'Fanzone Hip-Hop',
                'zone_code' => null,
                'price' => 950000,
                'total_quantity' => 40,
                'remaining_quantity' => 40,
            ]);
            TicketType::create([
                'event_id' => $rapViet->id,
                'name' => 'GA Standing',
                'zone_code' => null,
                'price' => 600000,
                'total_quantity' => 80,
                'remaining_quantity' => 80,
            ]);
        }

        // First reconcile all events so seats & remaining_quantity match real paid Ticket rows
        foreach (Event::with('ticketTypes')->get() as $ev) {
            $bookedSeatIds = Ticket::whereHas('order', fn ($q) => $q->where('event_id', $ev->id)->where('status', 'paid'))
                ->whereNotNull('seat_id')
                ->pluck('seat_id')
                ->all();

            if ($ev->isSeated()) {
                Seat::where('event_id', $ev->id)->update(['status' => 'available']);
                if (! empty($bookedSeatIds)) {
                    Seat::whereIn('id', $bookedSeatIds)->update(['status' => 'booked']);
                }
            }

            foreach ($ev->ticketTypes as $tt) {
                $soldForType = Ticket::where('ticket_type_id', $tt->id)
                    ->whereHas('order', fn ($q) => $q->where('status', 'paid'))
                    ->count();
                $tt->update(['remaining_quantity' => max(0, $tt->total_quantity - $soldForType)]);
            }
        }

        // Target real ticket sales for diverse demonstration (High sales, Low sales, Unsold = 0)
        $salesTargets = [
            // High sales
            'rap-viet-all-star-reunion-sold-out' => 120,
            'my-tam-tri-am-encore-sap-dong-cong' => 65,
            'dem-nhac-thinh-phong-hoa-mi-toc-nau-acoustic' => 48,
            // Ended events with historical orders
            'acoustic-dem-dong-ha-noi-da-ket-thuc' => 12,
            'sky-tour-ky-niem-10-nam-am-nhac' => 10,
            // Low sales
            'countdown-warm-up-edm-night-2026' => 8,
            'tlinh-ai-live-experience-sap-dong-cong' => 6,
            'late-night-chill-session-14-15' => 5,
            'ravolution-electronic-odyssey-2027' => 5,
            'danang-sunset-indie-fest-2026' => 4,
            'son-tung-mtp-sky-symphony-gala' => 3,
            'den-vau-dong-am-summer-camp-2027' => 3,
            'anh-trai-say-hi-live-concert-2026' => 2,
            'chillies-tren-nhung-dam-may-concert-tour' => 2,
            'soobin-all-rounder-arena-tour-2027' => 2,
            // Unsold open concerts (0 orders, 0 tickets -> allow editing seat map & cancel)
            'ha-noi-symphony-night-2027' => 0,
            'saigon-indie-unplugged-2027' => 0,
            'saigon-electro-midnight-2027' => 0,
        ];

        $existingCodes = Ticket::pluck('ticket_code')->flip()->all();

        foreach ($salesTargets as $slug => $targetTotal) {
            if ($targetTotal <= 0) {
                continue;
            }

            $event = Event::with('ticketTypes')->where('slug', $slug)->first();
            if (! $event) {
                continue;
            }

            $alreadySold = Ticket::whereHas('order', fn ($q) => $q->where('event_id', $event->id)->where('status', 'paid'))->count();
            $needed = $targetTotal - $alreadySold;
            if ($needed <= 0) {
                continue;
            }

            $customerIdx = 0;
            $chunkSize = $needed >= 40 ? 20 : ($needed >= 10 ? 4 : max(1, $needed));

            while ($needed > 0) {
                $takeCount = min($needed, $chunkSize);
                $buyer = $customers[$customerIdx % count($customers)];
                $customerIdx++;

                $ticketRows = [];
                $orderTotal = 0.0;
                $seatIdsToBook = [];

                if ($event->isSeated()) {
                    $availableSeats = Seat::with('ticketType')
                        ->where('event_id', $event->id)
                        ->where('status', 'available')
                        ->take($takeCount)
                        ->get();

                    if ($availableSeats->isEmpty()) {
                        break;
                    }

                    foreach ($availableSeats as $seat) {
                        $price = (float) $seat->ticketType->price;
                        $orderTotal += $price;
                        $seatIdsToBook[] = $seat->id;
                        $ticketRows[] = [
                            'ticket_type_id' => $seat->ticket_type_id,
                            'seat_id' => $seat->id,
                            'price' => $price,
                        ];
                    }
                } else {
                    $types = $event->ticketTypes()->where('remaining_quantity', '>', 0)->get();
                    if ($types->isEmpty()) {
                        break;
                    }

                    $remainingToAssign = $takeCount;
                    foreach ($types as $tt) {
                        if ($remainingToAssign <= 0) {
                            break;
                        }
                        $canTake = min($remainingToAssign, (int) $tt->remaining_quantity);
                        for ($k = 0; $k < $canTake; $k++) {
                            $price = (float) $tt->price;
                            $orderTotal += $price;
                            $ticketRows[] = [
                                'ticket_type_id' => $tt->id,
                                'seat_id' => null,
                                'price' => $price,
                            ];
                        }
                        $tt->decrement('remaining_quantity', $canTake);
                        $remainingToAssign -= $canTake;
                    }
                }

                if (empty($ticketRows)) {
                    break;
                }

                $order = Order::create([
                    'user_id' => $buyer->id,
                    'event_id' => $event->id,
                    'original_amount' => $orderTotal,
                    'discount_amount' => 0,
                    'total_amount' => $orderTotal,
                    'status' => 'paid',
                ]);

                $now = now();
                $insertTickets = [];
                foreach ($ticketRows as $row) {
                    do {
                        $code = 'MG'.strtoupper(Str::random(2)).'-'.str_pad((string) random_int(0, 9999), 4, '0', STR_PAD_LEFT);
                    } while (isset($existingCodes[$code]));
                    $existingCodes[$code] = true;

                    $insertTickets[] = [
                        'order_id' => $order->id,
                        'user_id' => $buyer->id,
                        'ticket_type_id' => $row['ticket_type_id'],
                        'seat_id' => $row['seat_id'],
                        'ticket_code' => $code,
                        'price' => $row['price'],
                        'status' => 'valid',
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }

                Ticket::insert($insertTickets);

                if (! empty($seatIdsToBook)) {
                    Seat::whereIn('id', $seatIdsToBook)->update(['status' => 'booked']);
                    $grouped = collect($ticketRows)->groupBy('ticket_type_id');
                    foreach ($grouped as $ttId => $items) {
                        TicketType::where('id', $ttId)->decrement('remaining_quantity', $items->count());
                    }
                }

                $needed -= count($ticketRows);
            }
        }
    }

    /**
     * @return array<int, User>
     */
    private function ensureCustomers(): array
    {
        $password = Hash::make('password123');
        $defaultPinHash = Hash::make('123456');
        $defaultEncryptedPassword = Crypt::encryptString('password123');
        $defs = [
            ['name' => 'customer1', 'display_name' => 'Khách Hàng Demo', 'email' => 'customer@megatix.local'],
            ['name' => 'customer2', 'display_name' => 'Nguyễn Minh Quân', 'email' => 'customer2@megatix.local'],
            ['name' => 'customer3', 'display_name' => 'Trần Phương Linh', 'email' => 'customer3@megatix.local'],
            ['name' => 'customer4', 'display_name' => 'Lê Hoàng Nam', 'email' => 'customer4@megatix.local'],
            ['name' => 'customer5', 'display_name' => 'Phạm Khánh Huyền', 'email' => 'customer5@megatix.local'],
            ['name' => 'customer6', 'display_name' => 'Vũ Đức Anh', 'email' => 'customer6@megatix.local'],
        ];

        $result = [];
        foreach ($defs as $def) {
            $user = User::firstOrCreate(
                ['name' => $def['name']],
                [
                    'display_name' => $def['display_name'],
                    'email' => $def['email'],
                    'password' => $password,
                    'recoverable_password_encrypted' => $defaultEncryptedPassword,
                    'recovery_pin' => $defaultPinHash,
                    'role' => 'customer',
                    'balance' => 3000000,
                ]
            );

            if (empty($user->recovery_pin) && Hash::check('password123', $user->password)) {
                $user->update([
                    'recovery_pin' => $defaultPinHash,
                    'recoverable_password_encrypted' => $defaultEncryptedPassword,
                ]);
            }

            $result[] = $user;
        }

        return $result;
    }

    /**
     * @return array<string, User>
     */
    private function ensureOrganizers(): array
    {
        $defs = [
            'organizer1' => [
                'display_name' => 'Mega Stage',
                'email' => 'organizer@megatix.local',
                'company_name' => 'Mega Stage Entertainment',
                'phone' => '0912345678',
                'notes' => 'Đối tác tổ chức sự kiện chuyên nghiệp',
            ],
            'organizer2' => [
                'display_name' => 'Saigon Beat',
                'email' => 'organizer2@megatix.local',
                'company_name' => 'Saigon Beat Production',
                'phone' => '0923456789',
                'notes' => 'Đơn vị chuyên tổ chức Rap/EDM & Festival tại TP.HCM',
            ],
            'organizer3' => [
                'display_name' => 'Hanoi Soundwave',
                'email' => 'organizer3@megatix.local',
                'company_name' => 'Hanoi Soundwave Media',
                'phone' => '0934567890',
                'notes' => 'Đơn vị tổ chức Live Concert & Arena Tour tại Hà Nội',
            ],
            'organizer4' => [
                'display_name' => 'Central Live',
                'email' => 'organizer4@megatix.local',
                'company_name' => 'Central Live Festival',
                'phone' => '0945678901',
                'notes' => 'Đơn vị tổ chức đại nhạc hội khu vực Miền Trung - Nam',
            ],
            'organizer5' => [
                'display_name' => 'Indie Horizon',
                'email' => 'organizer5@megatix.local',
                'company_name' => 'Indie Horizon Studio',
                'phone' => '0956789012',
                'notes' => 'Không gian âm nhạc Indie, Acoustic và Live Band',
            ],
        ];

        $password = Hash::make('password123');
        $defaultPinHash = Hash::make('123456');
        $defaultEncryptedPassword = Crypt::encryptString('password123');
        $result = [];

        foreach ($defs as $username => $info) {
            $user = User::firstOrCreate(
                ['name' => $username],
                [
                    'display_name' => $info['display_name'],
                    'email' => $info['email'],
                    'password' => $password,
                    'recoverable_password_encrypted' => $defaultEncryptedPassword,
                    'recovery_pin' => $defaultPinHash,
                    'role' => 'organizer',
                    'balance' => 0,
                ]
            );

            OrganizerProfile::firstOrCreate(
                ['user_id' => $user->id],
                [
                    'company_name' => $info['company_name'],
                    'phone' => $info['phone'],
                    'status' => 'approved',
                    'notes' => $info['notes'],
                ]
            );

            $result[$username] = $user;
        }

        return $result;
    }

    private function ensureAdmin(): User
    {
        $admin = User::where('role', 'admin')->first();
        if ($admin) {
            return $admin;
        }

        return User::create([
            'name' => 'admin',
            'email' => 'admin@megatix.local',
            'password' => Hash::make('password123'),
            'recoverable_password_encrypted' => Crypt::encryptString('password123'),
            'recovery_pin' => Hash::make('123456'),
            'role' => 'admin',
            'balance' => 10000000,
        ]);
    }

    private function ensureCategories(): array
    {
        $defs = [
            'pop-music' => 'Pop Music',
            'rap-hip-hop' => 'Rap / Hip-Hop',
            'rock-metal' => 'Rock / Metal',
            'edm-festival' => 'EDM / Festival',
            'indie-acoustic' => 'Indie / Acoustic',
        ];

        $result = [];
        foreach ($defs as $slug => $name) {
            $result[$slug] = Category::firstOrCreate(['slug' => $slug], ['name' => $name]);
        }

        return $result;
    }

    private function ensureVenues(): array
    {
        $defs = [
            'my-dinh' => ['name' => 'Sân vận động Quốc gia Mỹ Đình', 'address' => 'Đường Lê Đức Thọ, Phường Mỹ Đình 1, Nam Từ Liêm', 'city' => 'Hà Nội'],
            'phu-tho' => ['name' => 'Nhà thi đấu Thể dục Thể thao Phú Thọ', 'address' => 'Số 1 Lữ Gia, Phường 15, Quận 11', 'city' => 'TP. Hồ Chí Minh'],
            'tthn' => ['name' => 'Trung tâm Hội nghị Quốc gia', 'address' => 'Đại lộ Thăng Long, Mễ Trì, Nam Từ Liêm', 'city' => 'Hà Nội'],
            'nha-hat-lon' => ['name' => 'Nhà Hát Lớn Hà Nội', 'address' => 'Số 1 Tràng Tiền, Hoàn Kiếm', 'city' => 'Hà Nội'],
            'van-phuc' => ['name' => 'Vạn Phúc City - Khu Đô Thị Vạn Phúc', 'address' => 'Quốc lộ 13, Hiệp Bình Phước, Thủ Đức', 'city' => 'TP. Hồ Chí Minh'],
            'tien-son' => ['name' => 'Cung Thể Thao Tiên Sơn', 'address' => 'Phan Đăng Lưu, Hòa Cường Bắc, Hải Châu', 'city' => 'Đà Nẵng'],
        ];

        $result = [];
        foreach ($defs as $key => $info) {
            $result[$key] = Venue::firstOrCreate(
                ['name' => $info['name']],
                ['address' => $info['address'], 'city' => $info['city']]
            );
        }

        return $result;
    }

    /**
     * Catalog of all 15 artists and their matching portrait & concert poster (*cc) assets.
     *
     * @return array<string, array{name: string, bio: string, image: string, concert_poster: string}>
     */
    public static function artistCatalog(): array
    {
        return [
            'son-tung' => [
                'name' => 'Sơn Tùng M-TP',
                'bio' => 'Nghệ sĩ biểu diễn hàng đầu V-Pop với hàng loạt kỷ lục âm nhạc quốc tế.',
                'image' => 'artists/sontung.png',
                'concert_poster' => 'events/posters/sontungcc.png',
            ],
            'den-vau' => [
                'name' => 'Đen Vâu',
                'bio' => 'Rapper mộc mạc mang đến những bản rap truyền cảm hứng và triết lý sống.',
                'image' => 'artists/denvau.png',
                'concert_poster' => 'events/posters/denvaucc.png',
            ],
            'soobin' => [
                'name' => 'SOOBIN',
                'bio' => 'Hoàng tử R&B với chất giọng lôi cuốn và khả năng trình diễn sân khấu đỉnh cao.',
                'image' => 'artists/soobin.png',
                'concert_poster' => 'events/posters/soobincc.png',
            ],
            'my-tam' => [
                'name' => 'Mỹ Tâm',
                'bio' => 'Giọng ca biểu tượng của V-Pop với những đêm nhạc Tri Âm đầy cảm xúc.',
                'image' => 'artists/mytam.webp',
                'concert_poster' => 'events/posters/mytamcc.png',
            ],
            'chillies' => [
                'name' => 'Chillies',
                'bio' => 'Ban nhạc Pop-Rock / Indie sở hữu loạt bản hit đình đám của thế hệ trẻ.',
                'image' => 'artists/chillies.png',
                'concert_poster' => 'events/posters/chilliescc.png',
            ],
            'tlinh' => [
                'name' => 'tlinh',
                'bio' => 'Nữ rapper & nghệ sĩ trẻ nổi bật với phong cách âm nhạc hiện đại, cá tính.',
                'image' => 'artists/tlinh.png',
                'concert_poster' => 'events/posters/tlinhcc.png',
            ],
            '2pillz' => [
                'name' => '2Pillz & Wokeup',
                'bio' => 'Bộ đôi Producer & DJ đứng sau hàng loạt sân khấu EDM / Rap cháy nhất Việt Nam.',
                'image' => 'artists/2pillz-wokeup.png',
                'concert_poster' => 'events/posters/2pillz-wokeupcc.png',
            ],
            'buc-tuong' => [
                'name' => 'Bức Tường',
                'bio' => 'Ban nhạc Rock tượng đài của âm nhạc Việt Nam với hơn 3 thập kỷ cống hiến.',
                'image' => 'artists/buctuong.png',
                'concert_poster' => 'events/posters/buctuongcc.png',
            ],
            'binz' => [
                'name' => 'Binz',
                'bio' => 'Nam rapper phong cách lãng tử với loạt bản hit Rap / Hip-Hop dẫn đầu xu hướng.',
                'image' => 'artists/binz.png',
                'concert_poster' => 'events/posters/binzcc.png',
            ],
            'dong-nhi' => [
                'name' => 'Đông Nhi',
                'bio' => 'Nữ ca sĩ V-Pop hàng đầu với khả năng trình diễn bùng nổ và vũ đạo chuyên nghiệp.',
                'image' => 'artists/dongnhi.png',
                'concert_poster' => 'events/posters/dongnhicc.png',
            ],
            'ha-anh-tuan' => [
                'name' => 'Hà Anh Tuấn',
                'bio' => 'Giọng ca trữ tình sâu lắng gắn liền với những đêm nhạc giao hưởng và acoustic sang trọng.',
                'image' => 'artists/haanhtuan.png',
                'concert_poster' => 'events/posters/haanhtuancc.png',
            ],
            'hoang-thuy-linh' => [
                'name' => 'Hoàng Thùy Linh',
                'bio' => 'Nghệ sĩ tiên phong kết hợp âm hưởng dân gian đương đại cùng nhạc điện tử sôi động.',
                'image' => 'artists/hoangthuylinh.png',
                'concert_poster' => 'events/posters/hoangthuylinhcc.png',
            ],
            'noo-phuoc-thinh' => [
                'name' => 'Noo Phước Thịnh',
                'bio' => 'Nam ca sĩ sở hữu giọng hát nội lực và loạt sân khấu đại nhạc hội hoành tráng.',
                'image' => 'artists/noophuocthinh.png',
                'concert_poster' => 'events/posters/noophuocthinhcc.png',
            ],
            'phuong-my-chi' => [
                'name' => 'Phương Mỹ Chi',
                'bio' => 'Giọng ca trẻ tài năng thổi làn gió mới kết hợp dân ca và âm nhạc hiện đại.',
                'image' => 'artists/phuongmychi.png',
                'concert_poster' => 'events/posters/phuongmychicc.png',
            ],
            'vu' => [
                'name' => 'Vũ.',
                'bio' => 'Hoàng tử Indie Việt với những giai điệu tự sự giàu cảm xúc và đêm nhạc mộc mạc.',
                'image' => 'artists/vu.png',
                'concert_poster' => 'events/posters/vucc.png',
            ],
        ];
    }

    /**
     * All preset concert poster paths stored in public storage so edits don't delete shared files.
     *
     * @return array<int, string>
     */
    public static function presetConcertPosters(): array
    {
        return array_values(array_column(self::artistCatalog(), 'concert_poster'));
    }

    /**
     * Canonical mapping from seeded concert slugs to artist keys so every concert poster matches its artist.
     *
     * @return array<string, string>
     */
    public static function eventArtistMapping(): array
    {
        return [
            'anh-trai-say-hi-live-concert-2026' => 'noo-phuoc-thinh',
            'show-cua-den-live-in-saigon-2026' => 'den-vau',
            'sky-tour-ky-niem-10-nam-am-nhac' => 'son-tung',
            'ravolution-music-festival-sap-bat-dau' => 'dong-nhi',
            'late-night-chill-session-14-15' => 'vu',
            'countdown-warm-up-edm-night-2026' => '2pillz',
            'dem-nhac-thinh-phong-hoa-mi-toc-nau-acoustic' => 'my-tam',
            'my-tam-tri-am-encore-sap-dong-cong' => 'my-tam',
            'tlinh-ai-live-experience-sap-dong-cong' => 'tlinh',
            'chillies-tren-nhung-dam-may-concert-tour' => 'chillies',
            'danang-sunset-indie-fest-2026' => 'phuong-my-chi',
            'son-tung-mtp-sky-symphony-gala' => 'son-tung',
            'rap-viet-all-star-reunion-sold-out' => 'binz',
            'soobin-all-rounder-arena-tour-2027' => 'soobin',
            'ravolution-electronic-odyssey-2027' => '2pillz',
            'den-vau-dong-am-summer-camp-2027' => 'den-vau',
            'acoustic-dem-dong-ha-noi-da-ket-thuc' => 'ha-anh-tuan',
            'buc-tuong-30-nam-rock-viet-cho-duyet' => 'buc-tuong',
            'underground-cypher-night-2027-cho-duyet' => 'binz',
            'midnight-rooftop-party-rejected' => 'dong-nhi',
            'neon-wave-festival-cancelled' => 'noo-phuoc-thinh',
            'ha-noi-symphony-night-2027' => 'ha-anh-tuan',
            'saigon-indie-unplugged-2027' => 'vu',
            'saigon-electro-midnight-2027' => 'hoang-thuy-linh',
        ];
    }

    private function ensureArtists(): array
    {
        $defs = self::artistCatalog();

        $result = [];
        foreach ($defs as $key => $info) {
            $artist = Artist::withTrashed()->firstOrCreate(
                ['name' => $info['name']],
                ['bio' => $info['bio'], 'image' => $info['image']]
            );

            if (empty($artist->image) || str_starts_with($artist->image, 'http') || str_starts_with($artist->image, 'images/')) {
                $artist->update([
                    'bio' => $info['bio'],
                    'image' => $info['image'],
                ]);
            }

            $result[$key] = $artist;
        }

        return $result;
    }
}
