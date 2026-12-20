<?php

/**
 * SPDX-FileCopyrightText: 2016-2026 Nextcloud GmbH and Nextcloud contributors
 * SPDX-FileCopyrightText: 2013-2014 Christian Weiske <cweiske@cweiske.de>
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\UserExternal;

use OCP\HintException;
use OCP\IDBConnection;
use OCP\IGroupManager;
use OCP\IUserManager;
use OCP\L10N\IFactory;
use OCP\Server;
use Psr\Log\LoggerInterface;

/**
 * Base class for external auth implementations that stores users
 * on their first login in a local table.
 * This is required for making many of the user-related ownCloud functions
 * work, including sharing files with them.
 */
abstract class Base extends \OC\User\Backend {
	protected string $backend = '';
	protected readonly LoggerInterface $logger;
	private readonly IDBConnection $db;
	private readonly IUserManager $userManager;
	private readonly IGroupManager $groupManager;

	/**
	 * Create new instance, set backend name.
	 *
	 * Dependencies are optional to allow backends to be instantiated with just
	 * a backend string (as before), while still being injectable for testing.
	 *
	 * @param string $backend Identifier of the backend
	 */
	public function __construct(
		string $backend,
		?IDBConnection $db = null,
		?IUserManager $userManager = null,
		?IGroupManager $groupManager = null,
		?LoggerInterface $logger = null,
	) {
		$this->backend = $backend;
		$this->logger = $logger ?? Server::get(LoggerInterface::class);
		$this->db = $db ?? Server::get(IDBConnection::class);
		$this->userManager = $userManager ?? Server::get(IUserManager::class);
		$this->groupManager = $groupManager ?? Server::get(IGroupManager::class);
	}

	/**
	 * Delete a user
	 *
	 * @param string $uid The username of the user to delete
	 *
	 * @return bool
	 */
	public function deleteUser($uid) {
		$query = $this->db->getQueryBuilder();
		$query->delete('users_external')
			->where($query->expr()->eq('uid', $query->createNamedParameter($uid)))
			->andWhere($query->expr()->eq('backend', $query->createNamedParameter($this->backend)));
		$query->executeStatement();
		return true;
	}

	/**
	 * Get display name of the user
	 *
	 * @param string $uid user ID of the user
	 *
	 * @return string display name
	 */
	public function getDisplayName($uid) {
		$query = $this->db->getQueryBuilder();
		$query->select('displayname')
			->from('users_external')
			->where($query->expr()->eq('uid', $query->createNamedParameter($uid)))
			->andWhere($query->expr()->eq('backend', $query->createNamedParameter($this->backend)));
		$result = $query->executeQuery();
		$user = $result->fetch();
		$result->closeCursor();

		$displayName = trim($user['displayname'] ?? '', ' ');
		if (!empty($displayName)) {
			return $displayName;
		} else {
			return $uid;
		}
	}

	/**
	 * Get a list of all display names and user ids.
	 *
	 * @return array with all displayNames (value) and the corresponding uids (key)
	 */
	public function getDisplayNames($search = '', $limit = null, $offset = null) {
		$query = $this->db->getQueryBuilder();
		$query->select('uid', 'displayname')
			->from('users_external')
			->where($query->expr()->iLike('displayname', $query->createNamedParameter('%' . $this->db->escapeLikeParameter($search) . '%')))
			->orWhere($query->expr()->iLike('uid', $query->createNamedParameter('%' . $this->db->escapeLikeParameter($search) . '%')))
			->andWhere($query->expr()->eq('backend', $query->createNamedParameter($this->backend)));
		if ($limit) {
			$query->setMaxResults($limit);
		}
		if ($offset) {
			$query->setFirstResult($offset);
		}
		$result = $query->executeQuery();

		$displayNames = [];
		while ($row = $result->fetch()) {
			$displayNames[$row['uid']] = $row['displayname'];
		}
		$result->closeCursor();

		return $displayNames;
	}

	/**
	 * Get a list of all users
	 *
	 * @return array with all uids
	 */
	public function getUsers($search = '', $limit = null, $offset = null) {
		$query = $this->db->getQueryBuilder();
		$query->select('uid')
			->from('users_external')
			->where($query->expr()->iLike('uid', $query->createNamedParameter($this->db->escapeLikeParameter($search) . '%')))
			->andWhere($query->expr()->eq('backend', $query->createNamedParameter($this->backend)));
		if ($limit) {
			$query->setMaxResults($limit);
		}
		if ($offset) {
			$query->setFirstResult($offset);
		}
		$result = $query->executeQuery();

		$users = [];
		while ($row = $result->fetch()) {
			$users[] = $row['uid'];
		}
		$result->closeCursor();

		return $users;
	}

	/**
	 * Determines if the backend can enlist users
	 *
	 * @return bool
	 */
	public function hasUserListings() {
		return true;
	}

	/**
	 * Change the display name of a user
	 *
	 * @param string $uid The username
	 * @param string $displayName The new display name
	 *
	 * @return true/false
	 */
	public function setDisplayName($uid, $displayName) {
		if (!$this->userExists($uid)) {
			return false;
		}

		$query = $this->db->getQueryBuilder();
		$query->update('users_external')
			->set('displayname', $query->createNamedParameter($displayName))
			->where($query->expr()->eq('uid', $query->createNamedParameter($uid)))
			->andWhere($query->expr()->eq('backend', $query->createNamedParameter($this->backend)));
		$query->executeStatement();

		return true;
	}

	/**
	 * Create user record in database
	 *
	 * @param string $uid The username
	 * @param array $groups Groups to add the user to on creation
	 *
	 * @return void
	 */
	protected function storeUser($uid, $groups = [], $email = '') {
		if (!$this->userExists($uid)) {
			$query = $this->db->getQueryBuilder();
			$query->insert('users_external')
				->values([
					'uid' => $query->createNamedParameter($uid),
					'backend' => $query->createNamedParameter($this->backend),
				]);
			$query->executeStatement();

			if ($groups) {
				$createduser = $this->userManager->get($uid);
				foreach ($groups as $group) {
					$this->groupManager->createGroup($group)->addUser($createduser);
				}
			}

			if ($email) {
				$createduser = \OC::$server->getUserManager()->get($uid);
				$createduser->setSystemEMailAddress(mb_strtolower(trim($email)));
			}
		}
	}

	/**
	 * Report that the external service could not be reached.
	 *
	 * For a user stored in this backend this throws, so the outage is not
	 * taken for a wrong password, e.g. by the periodic app password check.
	 * For other login names it returns false, so other user backends are
	 * still asked.
	 *
	 * @param string $uid The username
	 * @param string $message The error to log
	 *
	 * @return bool Always false
	 * @throws HintException If $uid is stored in this backend
	 */
	protected function serviceUnavailable(string $uid, string $message): bool {
		$this->logger->error($message, ['app' => 'user_external']);
		if ($this->userExists($uid)) {
			$l = Server::get(IFactory::class)->get('user_external');
			throw new HintException(
				$l->t('Login is temporarily unavailable'),
				$l->t('The login server cannot be reached. Please try again later.'),
			);
		}
		return false;
	}

	/**
	 * Check if a user exists
	 *
	 * @param string $uid the username
	 *
	 * @return boolean
	 */
	public function userExists($uid) {
		$query = $this->db->getQueryBuilder();
		$query->select($query->func()->count('*', 'num_users'))
			->from('users_external')
			->where($query->expr()->iLike('uid', $query->createNamedParameter($this->db->escapeLikeParameter($uid))))
			->andWhere($query->expr()->eq('backend', $query->createNamedParameter($this->backend)));
		$result = $query->executeQuery();
		$users = $result->fetchOne();
		$result->closeCursor();

		return $users > 0;
	}

	/**
	 * Count the number of users.
	 *
	 * @return int the number of users
	 */
	public function countUsers() {
		$query = $this->db->getQueryBuilder();
		$query->select($query->func()->count('*', 'num_users'))
			->from('users_external')
			->where($query->expr()->eq('backend', $query->createNamedParameter($this->backend)));
		$result = $query->executeQuery();
		$users = $result->fetchOne();
		$result->closeCursor();

		return $users;
	}

	/**
	 * Check a login against the external service without logging the user in.
	 *
	 * The login name is checked as entered first. If that fails and it is the
	 * email address of an account stored in this backend under another uid,
	 * that uid is checked instead.
	 *
	 * @param string $uid The login name (uid or email address)
	 * @param string $password The password
	 * @return string|false The uid on success, false otherwise; a login that differs from a stored uid only in letter case returns the stored uid if the external service accepts the password for it
	 */
	public function checkPassword($uid, $password) {
		$result = $this->authenticate($uid, $password);
		if ($result === false) {
			$resolvedUid = $this->resolveUid($uid);
			if ($resolvedUid === $uid) {
				return false;
			}
			$result = $this->authenticate($resolvedUid, $password);
			if ($result === false) {
				return false;
			}
		}

		$storedUid = $this->storedUid($result);
		if ($storedUid === $result || $this->authenticate($storedUid, $password) === false) {
			return $result;
		}
		return $storedUid;
	}

	/**
	 * Get the uid as stored in this backend, matched case-insensitively.
	 *
	 * @param string $uid The username
	 * @return string The stored uid, or $uid if it is not stored
	 */
	private function storedUid(string $uid): string {
		$query = $this->db->getQueryBuilder();
		$query->select('uid')
			->from('users_external')
			->where($query->expr()->iLike('uid', $query->createNamedParameter($this->db->escapeLikeParameter($uid))))
			->andWhere($query->expr()->eq('backend', $query->createNamedParameter($this->backend)))
			->setMaxResults(1);
		$result = $query->executeQuery();
		$storedUid = $result->fetchOne();
		$result->closeCursor();

		return is_string($storedUid) ? $storedUid : $uid;
	}

	/**
	 * Authenticate a login name against the external service and store the
	 * user on success.
	 *
	 * @param string $uid The login name
	 * @param string $password The password
	 * @return string|false The uid on success, false otherwise
	 */
	abstract protected function authenticate($uid, $password);

	/**
	 * Resolve a login name to a uid stored in this backend.
	 *
	 * Since Nextcloud 32, when a user logs in with their account email address,
	 * the email is passed directly to checkPassword() instead of the uid.
	 * This method maps the email back to the uid stored in users_external.
	 *
	 * @param string $loginName The login name (uid or email address)
	 * @return string The resolved uid, or the original loginName if no match is found
	 */
	protected function resolveUid(string $loginName): string {
		if (strpos($loginName, '@') === false) {
			return $loginName;
		}

		$users = $this->userManager->getByEmail($loginName);
		foreach ($users as $user) {
			$uid = $user->getUID();
			if ($this->userExists($uid)) {
				return $uid;
			}
		}

		return $loginName;
	}
}
