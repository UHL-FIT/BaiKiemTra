<?php
const SUPPORT_LABELS = ['refund'=>'Hoàn tiền', 'payment'=>'Thanh toán', 'staff'=>'Gặp nhân viên'];

// Trả về [loại cần nhân viên tiếp nhận hoặc null, câu trả lời].
function support_reply(string $body): array {
    $plain = preg_replace('/\p{M}/u', '', vn_unaccent($body));
    $text = trim(preg_replace('/[^a-z0-9%]+/', ' ', $plain));
    $has = static fn(string $words): bool => (bool)preg_match('/\b(?:'.$words.')\b/', $text);
    $refund = $has('hoan(?! tat| thanh| canh| hao)|hoan tien|tra lai tien|tra lai coc|doi tien|refund|lay lai tien|tra coc|tien ve');
    $payment = $has('thanh toan|chuyen khoan|chuyen tien|chuyen nham|da chuyen|ck|qr|ngan hang|giao dich|tru tien|mat tien|tien coc|dat coc|giai ngan|nhan tien|tien chua|tra tien|doi soat|bao chuyen|nap tien|rut tien|giu tien|payment|da ck|chuyen roi|chuyen xong|tien bi tru|bi tru|khong quet duoc ma|khong nhan duoc tien');
    $staff = $has('nhan vien|admin|quan tri vien|nguoi that|tu van vien|hotline|khieu nai|lien he ho tro');
    $issue = $has('loi|su co|van de|that bai|chua|khong (duoc|thay|nhan|the|thanh toan|chuyen|cap nhat|quet|vao|hoan)|khong thanh cong|sai|nham|tre|cham|bi|mat|tru tien|hai lan|2 lan|trung(?! gian)|da chuyen|da thanh toan|da tra|kiem tra|yeu cau|cho mai|can ho tro|lua dao|khong khop|khong len|khong hien|khong ve|khong xac nhan|khong cong|khong co|dang cho|qua han|bao lau|khi nao|muon hoan|can hoan|giup|ho tro|ko|khong dc|k dc');
    $guide = $has('cach|huong dan|quy trinh|nhu the nao|la gi|co duoc|chinh sach|neu|bao nhieu|may thang|phi|chia tien');
    $topic = null;
    if (($refund || $payment) && ($issue || $staff || (!$guide && !in_array($text, ['tien coc','dat coc','giu tien','giai ngan'],true)))) {
        $topic = $refund ? 'refund' : 'payment';
    } elseif ($staff || $has('lua dao')) {
        $topic = 'staff';
    }
    if ($topic) {
        return [$topic, 'Đã báo quản trị viên về yêu cầu “'.SUPPORT_LABELS[$topic].'”. Nhân viên sẽ trả lời tại đây. ' .
            ($topic === 'staff' ? 'Bạn hãy mô tả thêm vấn đề nhé.' : 'Bạn có thể gửi mã phiếu PT và thời điểm gặp lỗi. Không gửi OTP, mật khẩu hay thông tin thẻ. Đây là hệ thống mô phỏng, không chuyển tiền thật.')];
    }
    $rules = [
        ['hoan(?! tat| thanh| canh| hao)|tra lai tien|refund|tu choi|tra coc|lay lai tien', 'Khi hủy hoặc bị từ chối, hãy xem trạng thái hoàn tiền mô phỏng trong “Yêu cầu của tôi”. Với nhóm thuê, chỉ các phần đã báo chuyển được tính. Chọn “Yêu cầu hoàn tiền” nếu cần kiểm tra.'],
        ['chia tien|o ghep|thue nhom|chia deu|them nguoi|doi nhom', 'Chọn số người và nhập tên từng bạn ở cùng. Hệ thống chia đều tiền cọc và tháng đầu, mỗi người có mã riêng. Bạn có thể sửa nhóm trước khi báo chuyển.'],
        ['giu tien|trung gian|giai ngan|escrow', 'Sau khi nhân viên xác nhận đủ các phần, hệ thống mô phỏng giữ tiền đến khi chủ trọ duyệt. Chủ trọ nhận phần còn lại sau phí '.payment_fee_percent().'.'],
        ['dat coc|tien coc|tra truoc', 'Khoản ban đầu gồm một tháng cọc và tháng thuê đầu tiên. Xem dự toán trên trang chi tiết phòng.'],
        ['thanh toan|chuyen khoan|qr|chuyen tien|tra tien|bao chuyen', 'Mở phiếu trong “Yêu cầu của tôi”, chọn đúng thành viên rồi bấm “Tôi đã chuyển khoản” để mô phỏng. Khi nhóm báo đủ, nhân viên sẽ kiểm tra. Không chuyển tiền thật.'],
        ['phi|hoa hong|chiet khau|5 ?%', 'Đăng phòng miễn phí. Phí nền tảng '.payment_fee_percent().' được trừ khi giải ngân cho chủ trọ.'],
        ['dang phong|dang tin|cho thue phong', 'Dùng tài khoản chủ trọ, mở mục quản lý phòng, chọn thêm phòng rồi nhập thông tin và tải 1–6 ảnh, tối đa 5 MB mỗi ảnh.'],
        ['tim phong|loc phong|phong trong|gia phong', 'Tại trang chủ, nhập khu vực, chọn giá, diện tích và số người. Chọn “Còn trống” để xem phòng có thể thuê.'],
        ['dat thue|thue phong|dat phong', 'Đăng nhập với tài khoản sinh viên, chọn phòng còn trống, điền số người rồi gửi yêu cầu thuê. Theo dõi tại “Yêu cầu của tôi”.'],
        ['luu phong|yeu thich', 'Nhấn trái tim trên ảnh phòng. Danh sách phòng đã lưu nằm trên trình duyệt bạn đang dùng.'],
        ['video|hinh anh|gui anh|gui file|dung luong', 'Nhấn kẹp giấy để chọn ảnh hoặc video, tối đa 200 MB mỗi tệp, rồi nhấn Gửi.'],
        ['huy', 'Mở “Yêu cầu của tôi” và chọn hủy nếu phiếu vẫn cho phép.'],
        ['cam on|thanks|thank you', 'Rất vui được hỗ trợ bạn!'],
        ['chao|hello|hi|alo', CHAT_BOT_WELCOME],
    ];
    foreach ($rules as [$words,$reply]) {
        if ($has($words)) return [null,$reply];
    }
    return [null, CHAT_BOT_FALLBACK];
}

function chat_send(mysqli $conn, array $user, int $cid, string $body, array $attachment, int $seen): void {
    $conn->begin_transaction();
    try {
        $conv = chat_fetch_one($conn, 'SELECT * FROM conversations WHERE id=? FOR UPDATE', 'i', [$cid]);
        if (!$conv || !chat_get_conversation_for_user($conn, $cid, $user)) {
            throw new DomainException('Hội thoại không khả dụng.');
        }
        $uid = (int)$user['id'];
        $mid = chat_insert_message($conn, $cid, $uid, $body, $attachment);
        if ($conv['type'] === 'support') {
            if ($user['role'] === 'admin') {
                // Không bỏ cảnh báo đến trong lúc nhân viên đang soạn tin.
                $conn->prepare('DELETE FROM support_queue WHERE conversation_id=? AND message_id<=?')->execute([$cid,$seen]);
            } else {
                [$topic,$answer] = support_reply($body);
                $pending = chat_fetch_one($conn,'SELECT topic FROM support_queue WHERE conversation_id=?','i',[$cid]);
                if ($pending && (!$topic || $topic === 'staff')) {
                    $conn->prepare('UPDATE support_queue SET message_id=? WHERE conversation_id=?')->execute([$mid,$cid]);
                } elseif ($topic) {
                    $conn->prepare('INSERT INTO support_queue(conversation_id,message_id,topic) VALUES(?,?,?)
                        ON DUPLICATE KEY UPDATE message_id=VALUES(message_id),topic=VALUES(topic)')->execute([$cid,$mid,$topic]);
                    if (!$pending || $pending['topic'] !== $topic) chat_insert_message($conn,$cid,null,$answer);
                } elseif (!$pending && $body !== '') {
                    $recent = chat_fetch_one($conn,"SELECT id FROM messages WHERE conversation_id=? AND sender_id<>? AND created_at>NOW()-INTERVAL 5 MINUTE LIMIT 1",'ii',[$cid,$uid]);
                    if (!$recent) chat_insert_message($conn,$cid,null,$answer);
                }
            }
        }
        $conn->commit();
    } catch (Throwable $ex) {
        $conn->rollback();
        throw $ex;
    }
}
