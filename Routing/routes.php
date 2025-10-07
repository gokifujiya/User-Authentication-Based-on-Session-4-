<?php
// ───────────────────────────────────────────────
// Load base response renderers
require_once __DIR__ . '/../Response/HTTPRenderer.php';
require_once __DIR__ . '/../Response/HTMLRenderer.php';
require_once __DIR__ . '/../Response/FlashData.php';
require_once __DIR__ . '/../Response/Render/RedirectRenderer.php';

// Load authentication & validation helpers
require_once __DIR__ . '/../Helpers/Authenticate.php';
require_once __DIR__ . '/../Helpers/ValidationHelper.php';

// Load types, DAO, and models
require_once __DIR__ . '/../Types/TypesValueType.php';
require_once __DIR__ . '/../Database/DataAccess/DAOFactory.php';
require_once __DIR__ . '/../Database/DataAccess/Interfaces/UserDAO.php';
require_once __DIR__ . '/../Database/DataAccess/Implementations/UserDAOImpl.php';
require_once __DIR__ . '/../Models/User.php';

// ───────────────────────────────────────────────
// Namespaces
use Response\HTTPRenderer;
use Response\HTMLRenderer;
use Response\FlashData;
use Response\Render\RedirectRenderer;

use Helpers\Authenticate;
use Helpers\ValidationHelper;

use Database\DataAccess\DAOFactory;
use Models\User;
use Types\ValueType;

$routes = [];

/**
 * GET /register
 * Show form unless already logged in, then redirect to /random/part with flash.
 */
$routes['register'] = function(): HTTPRenderer {
    if (Authenticate::isLoggedIn()) {
        FlashData::setFlashData('error', 'Cannot register as you are already logged in.');
        return new RedirectRenderer('random/part');
    }
    return new HTMLRenderer('page/register');
};

/**
 * POST /form/register
 * Validate, ensure unique email, create user (DAO hashes password), log in, redirect.
 */
$routes['form/register'] = function(): HTTPRenderer {
    if (Authenticate::isLoggedIn()) {
        FlashData::setFlashData('error', 'Cannot register as you are already logged in.');
        return new RedirectRenderer('random/part');
    }

    try {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            throw new \Exception('Invalid request method!');
        }

        // Strong validation rules
        $required = [
            'username'         => ValueType::STRING,
            'email'            => ValueType::EMAIL,
            'password'         => ValueType::PASSWORD,
            'confirm_password' => ValueType::PASSWORD,
            'company'          => ValueType::STRING,
        ];
        $data = ValidationHelper::validateFields($required, $_POST);

        if ($data['confirm_password'] !== $data['password']) {
            FlashData::setFlashData('error', 'Invalid Password!');
            return new RedirectRenderer('register');
        }

        $userDao = DAOFactory::getUserDAO();
        if ($userDao->getByEmail($data['email'])) {
            FlashData::setFlashData('error', 'Email is already in use!');
            return new RedirectRenderer('register');
        }

        $user = new User(
            username: $data['username'],
            email:    $data['email'],
            company:  $data['company'] ?: null
        );

        // DAO will hash the password internally (password_hash)
        $created = $userDao->create($user, $data['password']);
        if (!$created) {
            throw new \Exception('Failed to create new user!');
        }

        // Log the user in (attach user_id to session)
        Authenticate::loginAsUser($user);

        FlashData::setFlashData('success', 'Account successfully created.');
        return new RedirectRenderer('random/part');

    } catch (\InvalidArgumentException $e) {
        error_log($e->getMessage());
        FlashData::setFlashData('error', 'Invalid Data.');
        return new RedirectRenderer('register');
    } catch (\Throwable $e) {
        error_log($e->getMessage());
        FlashData::setFlashData('error', 'An error occurred.');
        return new RedirectRenderer('register');
    }
};

/**
 * GET /logout
 * End session and redirect to /random/part with flash.
 */
$routes['logout'] = function(): HTTPRenderer {
    if (!Authenticate::isLoggedIn()) {
        FlashData::setFlashData('error', 'Already logged out.');
        return new RedirectRenderer('random/part');
    }
    Authenticate::logoutUser();
    FlashData::setFlashData('success', 'Logged out.');
    return new RedirectRenderer('random/part');
};

return $routes;

