<?php
/**
 * Every enum file
 *
 * @package Mantle
 */

declare(strict_types=1);

namespace Mantle\Scheduling;

/**
 * Common frequencies for the #[Schedule] attribute.
 *
 * Each value is the frequency method it calls on the scheduled event.
 */
enum Every: string {
	case MINUTE          = 'everyMinute';
	case TWO_MINUTES     = 'everyTwoMinutes';
	case THREE_MINUTES   = 'everyThreeMinutes';
	case FOUR_MINUTES    = 'everyFourMinutes';
	case FIVE_MINUTES    = 'everyFiveMinutes';
	case TEN_MINUTES     = 'everyTenMinutes';
	case FIFTEEN_MINUTES = 'everyFifteenMinutes';
	case THIRTY_MINUTES  = 'everyThirtyMinutes';
	case HOUR            = 'hourly';
	case TWO_HOURS       = 'everyTwoHours';
	case THREE_HOURS     = 'everyThreeHours';
	case FOUR_HOURS      = 'everyFourHours';
	case SIX_HOURS       = 'everySixHours';
	case DAY             = 'daily';
	case WEEK            = 'weekly';
	case MONTH           = 'monthly';
	case QUARTER         = 'quarterly';
	case YEAR            = 'yearly';
}
