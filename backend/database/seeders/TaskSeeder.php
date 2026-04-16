<?php

namespace Database\Seeders;

use App\Models\Client;
use App\Models\Project;
use App\Models\Task;
use App\Models\TimeLog;
use App\Models\User;
use Illuminate\Database\Seeder;

class TaskSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::where('role', 'admin')->first();
        $statuses = ['todo', 'in_progress', 'done'];
        $priorities = ['low', 'medium', 'high'];

        $taskTitles = [
            'تصميم واجهة المستخدم', 'تطوير صفحة الرئيسية', 'إعداد قاعدة البيانات',
            'تكامل API', 'اختبار وظيفة الدفع', 'تحسين الأداء', 'إصلاح أخطاء التصميم',
            'كتابة الوثائق', 'مراجعة الكود', 'نشر التحديثات',
        ];

        $clients = Client::with('projects')->get();

        foreach ($clients as $client) {
            foreach ($client->projects->take(1) as $project) {
                foreach (array_rand($taskTitles, 5) as $idx) {
                    $task = Task::create([
                        'project_id'  => $project->id,
                        'client_id'   => $client->id,
                        'assigned_to' => $admin->id,
                        'title'       => $taskTitles[$idx],
                        'status'      => $statuses[array_rand($statuses)],
                        'priority'    => $priorities[array_rand($priorities)],
                        'due_date'    => now()->addDays(rand(1, 30)),
                    ]);

                    // Add time log
                    if ($task->status === 'done') {
                        TimeLog::create([
                            'task_id'     => $task->id,
                            'user_id'     => $admin->id,
                            'start_time'  => now()->subHours(rand(1, 8)),
                            'end_time'    => now(),
                            'duration'    => rand(60, 480),
                            'hourly_rate' => $admin->hourly_rate,
                        ]);
                    }
                }
            }
        }
    }
}
