<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Paginator::useBootstrapFive();

        // Live pending-work counters shown beside admin navigation categories.
        View::composer('layouts.admin', function ($view): void {
            $counts = [
                'reservations' => 0,
                'orders' => 0,
                'shipping' => 0,
                'payments' => 0,
                'inventory' => 0,
                'procurement' => 0,
                'repairs' => 0,
                'refunds' => 0,
            ];

            if (!Auth::check()) {
                $view->with('adminPendingCounts', $counts);
                return;
            }

            if (Schema::hasTable('book_reservations')) {
                $counts['reservations'] = DB::table('book_reservations')->where('status', 'queued')->count();
            }
            if (Schema::hasTable('borrow_orders')) {
                $counts['orders'] = DB::table('borrow_orders')->where('status', 'pending')->count();
                if (Schema::hasColumn('borrow_orders', 'shipping_status')) {
                    $counts['shipping'] = DB::table('borrow_orders')
                        ->whereIn('status', ['borrowing', 'overdue'])
                        ->whereIn('shipping_status', ['packed', 'shipped', 'in_transit', 'out_for_delivery', 'delivery_failed', 'return_shipped', 'return_in_transit'])
                        ->count();
                }
            }
            if (Schema::hasTable('payments')) {
                $counts['payments'] = DB::table('payments')->where('status', 'pending')->count();
            }
            if (Schema::hasTable('inventory_receipts')) {
                $counts['inventory'] += DB::table('inventory_receipts')->where('status', 'pending')->count();
            }
            if (Schema::hasTable('inventory_repairs')) {
                $counts['repairs'] = DB::table('inventory_repairs')->where('status', 'pending')->count();
                $counts['inventory'] += $counts['repairs'];
            }
            if (Schema::hasTable('purchase_orders')) {
                $counts['procurement'] = DB::table('purchase_orders')->whereIn('status', ['submitted', 'approved', 'partially_received'])->count();
            }
            if (Schema::hasTable('refunds')) {
                $counts['refunds'] = DB::table('refunds')->where('status', 'pending')->count();
            }

            $view->with('adminPendingCounts', $counts);
        });
    }
}
