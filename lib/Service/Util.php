<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2020 Nextcloud GmbH and Nextcloud contributors
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\Notes\Service;

use OCP\IL10N;
use Psr\Log\LoggerInterface;

class Util {
	public function __construct(
		public IL10N $l10n,
		public LoggerInterface $logger,
	) {
	}

	/**
	 * Converts text that is not valid UTF-8, as older Windows programs write it.
	 *
	 * UTF-16 is recognised by its byte order mark. Otherwise only the bytes that
	 * are not part of a UTF-8 character are read as Windows-1252, so that a
	 * single wrong byte does not garble the rest of the text.
	 */
	public static function toUtf8(string $text) : string {
		$utf16 = ["\xFF\xFE" => 'UTF-16LE', "\xFE\xFF" => 'UTF-16BE'][substr($text, 0, 2)] ?? null;
		if ($utf16 !== null) {
			return mb_convert_encoding(substr($text, 2), 'UTF-8', $utf16);
		}
		$utf8Character = '[\x00-\x7F]++'
			. '|[\xC2-\xDF][\x80-\xBF]'
			. '|\xE0[\xA0-\xBF][\x80-\xBF]|\xED[\x80-\x9F][\x80-\xBF]|[\xE1-\xEC\xEE\xEF][\x80-\xBF]{2}'
			. '|\xF0[\x90-\xBF][\x80-\xBF]{2}|[\xF1-\xF3][\x80-\xBF]{3}|\xF4[\x80-\x8F][\x80-\xBF]{2}';
		return preg_replace_callback(
			'/(?:' . $utf8Character . ')(*SKIP)(*FAIL)|[\x80-\xFF]/',
			static fn (array $match) : string => mb_convert_encoding($match[0], 'UTF-8', 'Windows-1252'),
			$text,
		) ?? mb_convert_encoding($text, 'UTF-8', 'Windows-1252');
	}

	/**
	 * @template T
	 * @param callable(): T $f
	 * @return T
	 */
	public static function retryIfLocked(callable $f, int $maxRetries = 5, int $sleep = 1) {
		for ($try = 1; $try <= $maxRetries; $try++) {
			try {
				return $f();
			} catch (\OCP\Lock\LockedException $e) {
				if ($try >= $maxRetries) {
					throw $e;
				}
				sleep($sleep);
			}
		}
	}
}
