<?php

namespace Database\Seeders;

use App\Models\Discount;
use App\Models\DiscountUsage;
use App\Models\Event;
use App\Models\Order;
use App\Models\Review;
use App\Models\Seat;
use App\Models\Ticket;
use App\Models\User;
use App\Models\WalletTransaction;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Hash;

class DemoReviewsSeeder extends Seeder
{
    public function run(): void
    {
        $password = Hash::make('password123');
        $defaultPinHash = Hash::make('123456');
        $defaultEncryptedPassword = Crypt::encryptString('password123');

        $samples = [
            [
                'name' => 'customer2',
                'display_name' => 'Nguyễn Minh Quân',
                'email' => 'customer2@megatix.local',
                'balance' => 3500000,
                'event_slug' => 'son-tung-mtp-sky-symphony-gala',
                'quantity' => 1,
                'ticket_codes' => ['MEGA-9102'],
                'discount_code' => null,
                'rating' => 5.0,
                'comment' => 'Giao diện chọn từng dãy ghế qua popup rất mượt, đặt xong nhận mã vé điện tử 8 ký tự ngay trong mục Vé của tôi. Cực kỳ tiện!',
                'hours_ago' => 2,
            ],
            [
                'name' => 'customer3',
                'display_name' => 'Trần Phương Linh',
                'email' => 'customer3@megatix.local',
                'balance' => 2700000,
                'event_slug' => 'danang-sunset-indie-fest-2026',
                'quantity' => 2,
                'ticket_codes' => ['TIXB-4821', 'TIXB-4822'],
                'discount_code' => null,
                'rating' => 4.5,
                'comment' => 'Thanh toán bằng ví nội bộ chỉ mất chưa tới 3 giây, không bị lỗi nghẽn cổng lúc săn vé. Rất hài lòng với trải nghiệm mua vé tại đây.',
                'hours_ago' => 7,
            ],
            [
                'name' => 'customer4',
                'display_name' => 'Lê Hoàng Nam',
                'email' => 'customer4@megatix.local',
                'balance' => 4200000,
                'event_slug' => 'soobin-all-rounder-arena-tour-2027',
                'quantity' => 1,
                'ticket_codes' => ['SOOB-7315'],
                'discount_code' => null,
                'rating' => 5.0,
                'comment' => 'Mức giá niêm yết rõ ràng từng hạng vé, không phát sinh phí ẩn. Chính sách tự động hoàn tiền 100% nếu hủy show giúp mình rất yên tâm khi đặt sớm.',
                'hours_ago' => 24,
            ],
            [
                'name' => 'customer5',
                'display_name' => 'Phạm Khánh Huyền',
                'email' => 'customer5@megatix.local',
                'balance' => 1940000,
                'event_slug' => 'chillies-tren-nhung-dam-may-concert-tour',
                'quantity' => 2,
                'ticket_codes' => ['CHIL-6091', 'CHIL-6092'],
                'discount_code' => 'CHILLIES15',
                'rating' => 4.5,
                'comment' => 'Mua 2 vé rủ bạn đi chung áp được mã giảm giá CHILLIES15 tiết kiệm hẳn 15%. Sơ đồ chọn dãy ghế dễ thao tác cả trên điện thoại.',
                'hours_ago' => 48,
            ],
            [
                'name' => 'customer6',
                'display_name' => 'Vũ Đức Anh',
                'email' => 'customer6@megatix.local',
                'balance' => 2500000,
                'event_slug' => 'anh-trai-say-hi-live-concert-2026',
                'quantity' => 1,
                'ticket_codes' => ['ATSH-3390'],
                'discount_code' => null,
                'rating' => 5.0,
                'comment' => 'Nạp tiền vào ví sandbox rất nhanh, lịch sử giao dịch trừ tiền minh bạch rõ ràng. Chắc chắn sẽ tiếp tục săn vé concert trên MEGATIX!',
                'hours_ago' => 72,
            ],
        ];

        foreach ($samples as $sample) {
            $user = User::firstOrCreate(
                ['name' => $sample['name']],
                [
                    'display_name' => $sample['display_name'],
                    'email' => $sample['email'],
                    'password' => $password,
                    'recoverable_password_encrypted' => $defaultEncryptedPassword,
                    'recovery_pin' => $defaultPinHash,
                    'role' => 'customer',
                    'balance' => $sample['balance'],
                ]
            );

            // Keep display_name synced if user already existed without one
            if (! filled($user->display_name)) {
                $user->update(['display_name' => $sample['display_name']]);
            }

            // Skip seeding order/review if this sample user already has a review
            if ($user->reviews()->exists()) {
                continue;
            }

            $event = Event::with('ticketTypes')->where('slug', $sample['event_slug'])->first();
            if (! $event || $event->ticketTypes->isEmpty()) {
                $event = Event::with('ticketTypes')
                    ->where('status', 'approved')
                    ->whereHas('ticketTypes', function ($q) use ($sample) {
                        $q->where('remaining_quantity', '>=', $sample['quantity']);
                    })
                    ->first();
            }
            if (! $event || $event->ticketTypes->isEmpty()) {
                continue;
            }

            $ticketType = $event->ticketTypes->firstWhere('remaining_quantity', '>=', $sample['quantity']);
            if (! $ticketType) {
                continue;
            }

            $originalAmount = (float) $ticketType->price * $sample['quantity'];
            $discountAmount = 0.0;
            $discountModel = null;

            if ($sample['discount_code']) {
                $discountModel = Discount::where('code', $sample['discount_code'])->first();
                if ($discountModel) {
                    $discountAmount = round($originalAmount * ($discountModel->discount_percent / 100));
                }
            }

            $totalAmount = max(0, $originalAmount - $discountAmount);
            $createdAt = now()->subHours($sample['hours_ago']);

            WalletTransaction::create([
                'user_id' => $user->id,
                'amount' => $sample['balance'] + $totalAmount,
                'type' => 'deposit',
                'description' => 'Nạp tiền vào ví qua Cổng Giả lập (Mock Sandbox)',
                'created_at' => $createdAt->copy()->subMinutes(10),
                'updated_at' => $createdAt->copy()->subMinutes(10),
            ]);

            $seats = collect();
            if ($event->isSeated()) {
                $seats = Seat::where('ticket_type_id', $ticketType->id)
                    ->where('status', 'available')
                    ->take($sample['quantity'])
                    ->get();

                if ($seats->count() < $sample['quantity']) {
                    continue;
                }

                Seat::whereIn('id', $seats->pluck('id'))->update(['status' => 'booked']);
            }

            $ticketType->decrement('remaining_quantity', $sample['quantity']);

            WalletTransaction::create([
                'user_id' => $user->id,
                'amount' => -$totalAmount,
                'type' => 'payment',
                'description' => "Thanh toán mua {$sample['quantity']} vé xem concert: {$event->title}",
                'created_at' => $createdAt->copy()->subMinutes(5),
                'updated_at' => $createdAt->copy()->subMinutes(5),
            ]);

            $order = Order::create([
                'user_id' => $user->id,
                'event_id' => $event->id,
                'original_amount' => $originalAmount,
                'discount_amount' => $discountAmount,
                'discount_id' => $discountModel?->id,
                'total_amount' => $totalAmount,
                'status' => 'paid',
                'created_at' => $createdAt->copy()->subMinutes(5),
                'updated_at' => $createdAt->copy()->subMinutes(5),
            ]);

            if ($discountModel) {
                DiscountUsage::firstOrCreate(
                    [
                        'discount_id' => $discountModel->id,
                        'user_id' => $user->id,
                    ],
                    [
                        'order_id' => $order->id,
                        'discount_amount' => $discountAmount,
                    ]
                );
            }

            for ($i = 0; $i < $sample['quantity']; $i++) {
                $code = $sample['ticket_codes'][$i];
                if (Ticket::where('ticket_code', $code)->exists()) {
                    $code = strtoupper(substr($sample['name'], -2)).'T-'.random_int(1000, 9999);
                }

                Ticket::create([
                    'order_id' => $order->id,
                    'user_id' => $user->id,
                    'ticket_type_id' => $ticketType->id,
                    'seat_id' => $seats->get($i)?->id,
                    'ticket_code' => $code,
                    'price' => $ticketType->price,
                    'status' => 'valid',
                ]);
            }

            $review = Review::create([
                'user_id' => $user->id,
                'order_id' => $order->id,
                'rating' => $sample['rating'],
                'comment' => $sample['comment'],
            ]);

            // Set staggered timestamps so homepage diffForHumans() looks natural
            $review->timestamps = false;
            $review->created_at = $createdAt;
            $review->updated_at = $createdAt;
            $review->save();
        }
    }
}
