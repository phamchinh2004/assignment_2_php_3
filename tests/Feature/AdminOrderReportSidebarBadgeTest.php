<?php

namespace Tests\Feature;

use App\Models\Frozen_order;
use App\Models\OrderReport;
use App\Models\User;
use App\Services\AdminHeaderService;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AdminOrderReportSidebarBadgeTest extends TestCase
{
    public function createApplication(): Application
    {
        $app = require __DIR__ . '/../../bootstrap/app.php';
        $app->make(Kernel::class)->bootstrap();

        return $app;
    }

    protected function setUp(): void
    {
        if (!in_array('sqlite', \PDO::getAvailableDrivers(), true)) {
            $this->markTestSkipped('Enable pdo_sqlite to run isolated sidebar badge tests.');
        }

        parent::setUp();

        config()->set('database.default', 'sqlite');
        config()->set('database.connections.sqlite.database', ':memory:');
        config()->set('database.connections.sqlite.foreign_key_constraints', false);
        DB::purge('sqlite');

        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('full_name');
            $table->string('username')->unique();
            $table->string('avatar')->nullable();
            $table->string('role');
            $table->string('status')->default('activated');
            $table->unsignedBigInteger('referrer_id')->nullable();
            $table->timestamps();
        });
        Schema::create('conversations', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('staff_id');
            $table->uuid('public_id');
            $table->timestamps();
        });
        Schema::create('messages', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('conversation_id');
            $table->unsignedBigInteger('sender_id');
            $table->text('message');
            $table->string('type')->default('text');
            $table->string('kind')->default('text');
            $table->boolean('is_read')->default(false);
            $table->timestamps();
        });
        Schema::create('message_reads', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('message_id');
            $table->unsignedBigInteger('user_id');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });
        Schema::create('notifications', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('type');
            $table->morphs('notifiable');
            $table->text('data');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });
        Schema::create('wallet_balance_histories', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('type');
            $table->string('status');
        });
        Schema::create('lucky_wheel_spins', function (Blueprint $table) {
            $table->id();
            $table->string('reward_type');
            $table->string('reward_status');
        });
        Schema::create('frozen_orders', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->string('status')->nullable();
            $table->timestamps();
        });
        Schema::create('order_reports', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('frozen_order_id')->nullable();
            $table->unsignedBigInteger('reported_by');
            $table->string('status')->default('pending');
            $table->timestamps();
        });
        Schema::create('bug_reports', function (Blueprint $table) {
            $table->id();
            $table->string('status');
        });
        Schema::create('manager_settings', function (Blueprint $table) {
            $table->id();
            $table->string('manager_code');
            $table->string('manager_name')->nullable();
            $table->unsignedBigInteger('parent_manager_setting_id')->nullable();
            $table->timestamps();
        });
        Schema::create('user_manager_settings', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('manager_setting_id');
            $table->boolean('is_active')->default(false);
            $table->timestamps();
        });
    }

    public function test_sidebar_badge_excludes_pending_reports_whose_orders_are_completed(): void
    {
        $owner = User::query()->create([
            'full_name' => 'Owner',
            'username' => 'owner_badge',
            'role' => User::ROLE_OWNER,
            'status' => 'activated',
        ]);

        $customer = User::query()->create([
            'full_name' => 'Customer',
            'username' => 'customer_badge',
            'role' => User::ROLE_MEMBER,
            'status' => 'activated',
        ]);

        // 1. Pending report with pending frozen order -> should be counted
        $pendingOrder = Frozen_order::query()->create([
            'user_id' => $customer->id,
            'status' => 'pending',
        ]);
        OrderReport::query()->create([
            'frozen_order_id' => $pendingOrder->id,
            'reported_by' => $customer->id,
            'status' => 'pending',
        ]);

        // 2. Pending report with null frozen order status -> should be counted
        $nullStatusOrder = Frozen_order::query()->create([
            'user_id' => $customer->id,
            'status' => null,
        ]);
        OrderReport::query()->create([
            'frozen_order_id' => $nullStatusOrder->id,
            'reported_by' => $customer->id,
            'status' => 'pending',
        ]);

        // 3. Pending report whose frozen order is completed -> must NOT be counted
        $completedOrder = Frozen_order::query()->create([
            'user_id' => $customer->id,
            'status' => 'completed',
        ]);
        OrderReport::query()->create([
            'frozen_order_id' => $completedOrder->id,
            'reported_by' => $customer->id,
            'status' => 'pending',
        ]);

        // 4. Resolved report with pending frozen order -> must NOT be counted
        OrderReport::query()->create([
            'frozen_order_id' => $pendingOrder->id,
            'reported_by' => $customer->id,
            'status' => 'approved',
        ]);

        $state = app(AdminHeaderService::class)->state($owner);

        $this->assertSame(2, $state['sidebar_badges']['order_reports']);
    }

    public function test_sidebar_badge_returns_zero_for_user_without_order_reports_view_permission(): void
    {
        $member = User::query()->create([
            'full_name' => 'Member',
            'username' => 'member_badge',
            'role' => User::ROLE_MEMBER,
            'status' => 'activated',
        ]);

        $pendingOrder = Frozen_order::query()->create([
            'user_id' => $member->id,
            'status' => 'pending',
        ]);
        OrderReport::query()->create([
            'frozen_order_id' => $pendingOrder->id,
            'reported_by' => $member->id,
            'status' => 'pending',
        ]);

        $state = app(AdminHeaderService::class)->state($member);

        $this->assertSame(0, $state['sidebar_badges']['order_reports']);
    }
}
