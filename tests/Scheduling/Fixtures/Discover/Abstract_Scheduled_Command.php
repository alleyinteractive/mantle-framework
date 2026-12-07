<?php
namespace Mantle\Tests\Scheduling\Fixtures\Discover;

use Mantle\Console\Command;
use Mantle\Scheduling\Attributes\Schedule;

#[Schedule( 'hourly' )]
abstract class Abstract_Scheduled_Command extends Command {}
