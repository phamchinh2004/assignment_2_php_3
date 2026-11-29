-- ============================================================
-- DB CLEANUP SCRIPT - Chạy trước khi bàn giao cho khách
-- Ngày tạo: 2026-11-29
--
-- GIỮ NGUYÊN:
--   orders, statuses, order_status_timings, ranks, partners,
--   manager_settings, sections, section_languages,
--   banners, banner_images, lucky_wheel_settings,
--   frozen_order_settings
--
-- XOÁ:
--   users, user_manager_settings,
--   conversations, messages, message_reads, conversation_notification_mutes,
--   notifications,
--   transaction_histories, wallet_balance_histories,
--   lucky_wheel_spins, user_spin_progresses,
--   frozen_orders, order_reports, status_orders,
--   feature_announcements, feature_announcement_reads, feature_announcement_targets,
--   user_bans, bug_reports,
--   failed_jobs, jobs,
--   personal_access_tokens, password_reset_tokens
-- ============================================================

-- ============================================================
-- Dùng DELETE FROM thay TRUNCATE để tương thích phpMyAdmin
-- (DELETE chỉ check FK ở cấp row, không cần tắt FOREIGN_KEY_CHECKS)
-- Thứ tự: bảng con trước, bảng cha sau
-- ============================================================

-- ----------------------------------------------------------
-- 1. Auth tokens
-- ----------------------------------------------------------
DELETE FROM personal_access_tokens;
DELETE FROM password_reset_tokens;

-- ----------------------------------------------------------
-- 2. Queue jobs
-- ----------------------------------------------------------
DELETE FROM failed_jobs;
DELETE FROM jobs;

-- ----------------------------------------------------------
-- 3. Feature announcements (reads/targets trước, announcements sau)
-- ----------------------------------------------------------
DELETE FROM feature_announcement_reads;
DELETE FROM feature_announcement_targets;
DELETE FROM feature_announcements;

-- ----------------------------------------------------------
-- 4. Bans & bug reports
-- ----------------------------------------------------------
DELETE FROM user_bans;
DELETE FROM bug_reports;

-- ----------------------------------------------------------
-- 5. Phân quyền nhân viên
-- ----------------------------------------------------------
DELETE FROM user_manager_settings;

-- ----------------------------------------------------------
-- 6. Chat (reads → messages → mutes → conversations)
-- ----------------------------------------------------------
DELETE FROM message_reads;
DELETE FROM messages;
DELETE FROM conversation_notification_mutes;
DELETE FROM conversations;

-- ----------------------------------------------------------
-- 7. Thông báo
-- ----------------------------------------------------------
DELETE FROM notifications;

-- ----------------------------------------------------------
-- 8. Lịch sử tài chính
-- ----------------------------------------------------------
DELETE FROM transaction_histories;
DELETE FROM wallet_balance_histories;

-- ----------------------------------------------------------
-- 9. Vòng quay may mắn
-- ----------------------------------------------------------
DELETE FROM lucky_wheel_spins;
DELETE FROM user_spin_progresses;

-- ----------------------------------------------------------
-- 10. Đơn đông lạnh & báo cáo & log trạng thái
-- ----------------------------------------------------------
DELETE FROM frozen_orders;
DELETE FROM order_reports;
DELETE FROM status_orders;

-- ----------------------------------------------------------
-- 11. Users: xoá CUỐI CÙNG
-- ----------------------------------------------------------
DELETE FROM users;

-- ============================================================
-- TẠO TÀI KHOẢN OWNER
-- Password mặc định: password  ← ĐỔI NGAY sau khi bàn giao
-- ============================================================
INSERT INTO users (
    full_name,
    username,
    email,
    phone,
    role,
    `password`,
    transaction_password,
    `status`,
    balance,
    frozen_balance,
    distribution_today,
    todays_discount,
    count_withdrawals,
    lucky_wheel_bonus_spins,
    clone_account,
    location_permission,
    created_at,
    updated_at
) VALUES (
    'Chủ hệ thống',                                                        -- full_name    ← đổi
    'owner',                                                        -- username     ← đổi
    'owner@example.com',                                            -- email        ← đổi
    NULL,                                                           -- phone
    'own',                                                          -- role
    '$2y$12$mF3DWVbpiJReh5GyozFQKuzzPLl1ocnzE43P.A6MoNtzTIZD6IOf.',  -- password = "password"  ← đổi hash
    '$2y$12$8nMbccwzhgCGDEAy0gixxursh.DH3wQcFZ37dGsmcmsZxzzZsg68e',  -- transaction_password = "password"  ← đổi hash
    'activated',
    0,
    0,
    0,
    0,
    0,
    0,
    0,
    'prompt',
    NOW(),
    NOW()
);

-- ----------------------------------------------------------
-- Kiểm tra sau khi chạy
-- ----------------------------------------------------------
SELECT 'users (member còn lại)' AS tbl, COUNT(*) AS cnt FROM users WHERE role = 'member'
UNION ALL SELECT 'conversations', COUNT(*) FROM conversations
UNION ALL SELECT 'messages', COUNT(*) FROM messages
UNION ALL SELECT 'notifications', COUNT(*) FROM notifications
UNION ALL SELECT 'transaction_histories', COUNT(*) FROM transaction_histories
UNION ALL SELECT 'wallet_balance_histories', COUNT(*) FROM wallet_balance_histories
UNION ALL SELECT 'lucky_wheel_spins', COUNT(*) FROM lucky_wheel_spins
UNION ALL SELECT 'frozen_orders', COUNT(*) FROM frozen_orders
UNION ALL SELECT 'status_orders', COUNT(*) FROM status_orders
UNION ALL SELECT 'order_reports', COUNT(*) FROM order_reports
UNION ALL SELECT 'feature_announcements', COUNT(*) FROM feature_announcements
UNION ALL SELECT 'failed_jobs', COUNT(*) FROM failed_jobs
UNION ALL SELECT 'user_manager_settings', COUNT(*) FROM user_manager_settings;
-- Tất cả các giá trị cnt ở trên phải = 0
