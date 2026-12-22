<?php
namespace Mantle\Tests\Scheduling\Fixtures\Discover;

use Mantle\Console\Command;
use Mantle\Scheduling\Attributes\Schedule;

#[Schedule( 'daily' )]
class Daily_Command extends Command {
	protected $name = 'test:scheduled-daily';

	public function handle(): int {
		return self::SUCCESS;
	}
}
