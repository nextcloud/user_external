<?php

/**
 * SPDX-FileCopyrightText: 2018-2026 Nextcloud GmbH and Nextcloud contributors
 * SPDX-FileCopyrightText: 2018 David Fullard <dave@theinternetmonkey.com>
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\UserExternal;

/**
 * User authentication against a SSH server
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
	protected function authenticate($uid, $password) {
		if (!extension_loaded('ssh2')) {
			$this->logger->error(
				'ERROR: php-ssh2 PECL module missing',
				['app' => 'user_external']
			);
			return false;
		}
		$connection = ssh2_connect($this->host, $this->port);
		if ($connection === false) {
			return $this->serviceUnavailable(
				$uid,
				'ERROR: Could not connect to SSH server: ' . $this->host . ':' . $this->port
			);
		}
		if (ssh2_auth_password($connection, $uid, $password)) {
			$this->storeUser($uid);
			return $uid;
		} else {
			return false;
		}
	}
}
