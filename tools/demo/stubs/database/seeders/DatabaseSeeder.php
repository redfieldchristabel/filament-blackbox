<?php

namespace Database\Seeders;

use App\Models\Comment;
use App\Models\Post;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;

/**
 * Demo data for the screenshots: made-up people, ~2 weeks of real audits.
 */
class DatabaseSeeder extends Seeder
{
    private Carbon $today;

    private function at(int $daysAgo, string $time, ?User $user): void
    {
        [$h, $m] = array_map('intval', explode(':', $time));
        Carbon::setTestNow($this->today->copy()->subDays($daysAgo)->setTime($h, $m));
        $user ? Auth::guard('web')->setUser($user) : Auth::guard('web')->forgetUser();
    }

    public function run(): void
    {
        $real = Carbon::now();
        $this->today = Carbon::now()->startOfDay();
        $this->at(15, '08:30', null);
        $aisha = User::create(['name' => 'Aisha Rahman', 'email' => 'aisha@example.test', 'password' => 'password']);
        $daniel = User::create(['name' => 'Daniel Okafor', 'email' => 'daniel@example.test', 'password' => 'password']);
        $mei = User::create(['name' => 'Mei Lin', 'email' => 'mei@example.test', 'password' => 'password']);

        $this->at(14, '09:12', $aisha);
        $pricing = Post::create(['title' => 'Q3 pricing update', 'category' => 'Pricing', 'status' => 'draft',
            'body' => 'Starter stays at 19 per month. Team moves to 49 per month from 1 July. Annual plans keep a two month discount.']);
        $launch = Post::create(['title' => 'Spring product launch checklist', 'category' => 'Marketing', 'status' => 'published', 'published_at' => Carbon::now(),
            'body' => 'Landing page, release notes, email to all customers, partner briefing, social posts on launch day.']);
        $onboarding = Post::create(['title' => 'Onboarding guide for new hires', 'category' => 'People', 'status' => 'draft',
            'body' => 'Day one: laptop, accounts and a buddy. Week one: shadow the support queue.']);
        $safety = Post::create(['title' => 'Warehouse safety notice', 'category' => 'Operations', 'status' => 'published', 'published_at' => Carbon::now(),
            'body' => 'Forklift lane B is closed for repairs until further notice.']);
        $survey = Post::create(['title' => 'Customer survey results', 'category' => 'Announcements', 'status' => 'review',
            'body' => '412 replies. Satisfaction is up 6 points. Top request: a dark mode for the dashboard.']);

        $this->at(12, '10:40', $aisha);
        $pricing->update(['title' => 'Q3 pricing update', 'status' => 'review']);

        $this->at(10, '14:05', $mei);
        $c1 = Comment::create(['post_id' => $pricing->id, 'author' => 'Mei Lin', 'body' => 'Can we keep the old Team price for customers who signed up before June?']);
        $this->at(10, '15:22', $daniel);
        Comment::create(['post_id' => $pricing->id, 'author' => 'Daniel Okafor', 'body' => 'Good call, adding a grandfather clause.']);

        $this->at(6, '16:31', $daniel);
        $safety->delete();

        $this->at(5, '11:18', $mei);
        $onboarding->update(['category' => 'People', 'status' => 'review',
            'body' => 'Day one: laptop, accounts and a buddy. Week one: shadow the support queue and meet each team lead. Week two: ship a small fix.']);

        $this->at(3, '13:02', $mei);
        $c1->update(['body' => 'Can we keep the old Team price for customers who signed up before 1 June?']);

        $this->at(2, '10:15', $aisha);
        $survey->update(['status' => 'published', 'published_at' => Carbon::now(), 'title' => 'Customer survey results: spring']);

        $this->at(1, '17:40', $daniel);
        $launch->update(['status' => 'archived']);

        $this->at(0, '02:15', $daniel);
        $pricing->update(['title' => 'Q3 pricing update for all plans', 'status' => 'published',
            'body' => 'Starter stays at 19 per month. Team moves to 59 per month from 1 July. Customers who joined before June keep 49.']);

        Carbon::setTestNow($real);
        Auth::guard('web')->forgetUser();
    }
}
