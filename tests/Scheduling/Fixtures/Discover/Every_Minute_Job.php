<?php
namespace Mantle\Tests\Scheduling\Fixtures\Discover;

use Mantle\Contracts\Queue\Job;
use Mantle\Scheduling\Attributes\Schedule;
use Mantle\Scheduling\Every;

#[Schedule( Every::MINUTE )]
class Every_Minute_Job implements Job {
	public function handle(): void {
		$_SERVER['__scheduled_job_ran'] = true;
	}
}
