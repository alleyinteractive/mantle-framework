<?php
namespace Mantle\Tests\Scheduling\Fixtures\Discover;

use Mantle\Console\Command;

class Unscheduled_Command extends Command {
	protected $name = 'test:unscheduled';

	public function handle(): int {
		return self::SUCCESS;
	}
}
