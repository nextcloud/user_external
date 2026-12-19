<?php

/**
 * SPDX-FileCopyrightText: 2018-2026 Nextcloud GmbH and Nextcloud contributors
 * SPDX-FileCopyrightText: 2018 David Fullard <dave@theinternetmonkey.com>
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\UserExternal;

/**
 * User authentication against a SSH server
 *
 * @category Apps
 * @package  UserExternal
 * @author   David Fullard <dave@theinternetmonkey.com>
 * @license  http://www.gnu.org/licenses/agpl AGPL
 * @link     http://github.com/owncloud/apps
 */

class SSH extends Base {
	private $host;
	private $port;

	/**
	 * Create a new SSH authentication provider
	 *
	 * @param string $host Hostname or IP address of SSH servr
	 */
	public function __construct($host, $port = 22) {
		parent::__construct($host);
		$this->host = $host;
		$this->port = $port;
	}

	/**
	 * Check if the password is correct without logging in
	 * Requires the php-ssh2 pecl extension
	 *
	 * @param string $uid The username
	 * @param string $password The password
	 *
	 * @return true/false
	 */
	public function checkPassword($uid, $password) {
		$uid = $this->resolveUid($uid);

		if (!extension_loaded('ssh2')) {
			$this->logger->error(
				'ERROR: php-ssh2 PECL module missing',
				['app' => 'user_external']
			);
			return false;
		}
		$connection = ssh2_connect($this->host, $this->port);
		if (ssh2_auth_password($connection, $uid, $password)) {
			$this->storeUser($uid);
			return $uid;
		} else {
			return false;
		}
	}
}
