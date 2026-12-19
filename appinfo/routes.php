<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 Nextcloud GmbH and Nextcloud contributors
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

return [
	'routes' => [
		['name' => 'Config#getBackends', 'url' => '/api/v1/backends', 'verb' => 'GET'],
		['name' => 'Config#setBackends', 'url' => '/api/v1/backends', 'verb' => 'PUT'],
	],
];
