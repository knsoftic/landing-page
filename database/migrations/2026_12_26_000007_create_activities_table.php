<?php

use App\Builder\Document;
use App\Builder\Templates;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->timestamp('disabled_at')->nullable();
            $table->string('disabled_note', 300)->nullable();
            $table->timestamp('last_seen_at')->nullable();
            $table->string('last_ip', 45)->nullable();
            $table->string('last_agent', 300)->nullable();
        });
        Schema::table('sites', function (Blueprint $table) {
            $table->string('template', 30)->nullable();
            // Empty when the design was chosen before this was written down. The template is then a guess.
            $table->timestamp('template_at')->nullable();
            $table->timestamp('disabled_at')->nullable();
        });

        // Who did what, and when. "user_id" is the person it is about, "admin_id" the admin who did it for them.
        Schema::create('activities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('admin_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('site_id')->nullable()->constrained()->nullOnDelete();
            $table->string('type', 30);
            $table->string('detail', 300)->nullable();
            $table->unsignedInteger('times')->default(1);
            $table->string('ip', 45)->nullable();
            $table->string('device', 10)->nullable();
            $table->string('browser', 30)->nullable();
            $table->string('system', 20)->nullable();
            $table->timestamps();
            $table->index(['user_id', 'updated_at']);
            $table->index(['site_id', 'updated_at']);
            $table->index(['type', 'updated_at']);
            $table->index('updated_at');
        });

        $this->fillIn();
        $this->guessTemplates();
    }

    /** What the other tables already know about the time before. */
    private function fillIn(): void
    {
        $rows = [];
        $add = function (string $type, ?string $time, int $user, ?string $detail = null, ?int $site = null, ?int $admin = null) use (&$rows) {
            if ($time) {
                $rows[] = ['type' => $type, 'user_id' => $user, 'admin_id' => $admin === $user ? null : $admin, 'site_id' => $site, 'detail' => $detail, 'created_at' => $time, 'updated_at' => $time];
            }
        };
        $root = '.'.config('sites.root_domain');

        foreach (DB::table('users')->get() as $user) {
            $add('register', $user->created_at, $user->id);
            $add('email.confirmed', $user->email_verified_at, $user->id);
        }
        $orders = DB::table('subdomain_requests')->get()->keyBy('id');
        foreach ($orders as $order) {
            $add('name.ordered', $order->created_at, $order->user_id, $order->subdomain.$root, $order->site_id);
            if (in_array($order->status, ['approved', 'rejected'], true)) {
                $add("name.{$order->status}", $order->reviewed_at, $order->user_id, $order->subdomain.$root, $order->site_id, $order->reviewed_by);
            }
        }
        foreach (DB::table('payments')->get() as $payment) {
            $order = $orders[$payment->subdomain_request_id];
            $add('name.paid', $payment->created_at, $order->user_id, $order->subdomain.$root, $order->site_id);
        }
        foreach (DB::table('sites')->get(['id', 'user_id', 'published_at']) as $site) {
            $add('site.published', $site->published_at, $site->user_id, null, $site->id);
        }
        foreach (array_chunk(collect($rows)->sortBy('created_at')->values()->all(), 50) as $chunk) {
            DB::table('activities')->insert($chunk);
        }

        if (Schema::hasTable('sessions')) {
            foreach (DB::table('sessions')->whereNotNull('user_id')->orderBy('last_activity')->get(['user_id', 'ip_address', 'user_agent', 'last_activity']) as $session) {
                DB::table('users')->where('id', $session->user_id)->update([
                    'last_seen_at' => Carbon::createFromTimestampUTC($session->last_activity)->toDateTimeString(),
                    'last_ip' => $session->ip_address,
                    'last_agent' => Str::limit((string) $session->user_agent, 300, ''),
                ]);
            }
        }
    }

    /** The design that shares the most texts and pictures with the website. */
    private function guessTemplates(): void
    {
        $words = fn (array $document) => array_unique(array_filter(Arr::flatten($document['pages'] ?? []), fn ($value) => is_string($value) && strlen($value) > 12));

        foreach (DB::table('sites')->whereNotNull('draft')->get(['id', 'subdomain', 'draft']) as $site) {
            $has = $words(json_decode($site->draft, true) ?? []);
            [$best, $most] = [null, 0.5];
            foreach (array_keys(Templates::all()) as $key) {
                $wanted = $words(Document::clean(Templates::build($key, Str::headline($site->subdomain)), $site->id));
                $share = count($wanted) > 3 ? count(array_intersect($wanted, $has)) / count($wanted) : 0;
                if ($share >= $most) {
                    [$best, $most] = [$key, $share];
                }
            }
            DB::table('sites')->where('id', $site->id)->update(['template' => $best]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('activities');
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn(['disabled_at', 'disabled_note', 'last_seen_at', 'last_ip', 'last_agent']));
        Schema::table('sites', fn (Blueprint $table) => $table->dropColumn(['template', 'template_at', 'disabled_at']));
    }
};
