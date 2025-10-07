<?php
// Ensure these are loaded
require_once __DIR__ . '/../Response/HTTPRenderer.php';
require_once __DIR__ . '/../Response/HTMLRenderer.php';
require_once __DIR__ . '/../Response/RedirectRenderer.php';

require_once __DIR__ . '/../Helpers/Authenticate.php';
require_once __DIR__ . '/../Helpers/FlashData.php';

// Validation + types (paths may vary in your repo)
require_once __DIR__ . '/../HelpersValidationHelper.php';       // contains class ValidationHelper
require_once __DIR__ . '/../Types/TypesValueType.php';          // contains class Types\ValueType

// DAO factory & User model
require_once __DIR__ . '/../Database/DataAccess/DAOFactory.php';
require_once __DIR__ . '/../Database/DataAccess/Interfaces/UserDAO.php';
require_once __DIR__ . '/../Database/DataAccess/Implementations/UserDAOImpl.php';
require_once __DIR__ . '/../Models/User.php';

use Response\HTTPRenderer;
use Response\HTMLRenderer;
use Response\RedirectRenderer;

use Helpers\Authenticate;
use Helpers\FlashData;

use Database\DataAccess\DAOFactory;
use Models\User;
use Types\ValueType;            // If your class is \Types\ValueType
use ValidationHelper;           // If ValidationHelper has no namespace; otherwise `use Helpers\ValidationHelper;`

// --- GET /register ---
$routes['register'] = $routes['/register'] = function(): HTTPRenderer {
    if (Authenticate::isLoggedIn()) {
        FlashData::setFlashData('error', 'Cannot register as you are already logged in.');
        return new RedirectRenderer('random/part');
    }
    return new HTMLRenderer('page/register');
};

// --- POST /form/register ---
$routes['form/register'] = $routes['/form/register'] = function(): HTTPRenderer {
    if (Authenticate::isLoggedIn()) {
        FlashData::setFlashData('error', 'Cannot register as you are already logged in.');
        return new RedirectRenderer('random/part');
    }

    try {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            throw new \Exception('Invalid request method!');
        }

        // Field rules (email + strong password)
        $required_fields = [
            'username'          => ValueType::STRING,
            'email'             => ValueType::EMAIL,
            'password'          => ValueType::PASSWORD,
            'confirm_password'  => ValueType::PASSWORD,
            'company'           => ValueType::STRING,
        ];

        // Validate
        $validated = ValidationHelper::validateFields($required_fields, $_POST);

        if ($validated['confirm_password'] !== $validated['password']) {
            FlashData::setFlashData('error', 'Invalid Password!');
            return new RedirectRenderer('register');
        }

        // Unique email
        $userDao = DAOFactory::getUserDAO();
        if ($userDao->getByEmail($validated['email'])) {
            FlashData::setFlashData('error', 'Email is already in use!');
            return new RedirectRenderer('register');
        }

        // Create user
        $user = new User(
            username: $validated['username'],
            email:    $validated['email'],
            company:  $validated['company'] ?: null
        );

        $ok = $userDao->create($user, $validated['password']); // DAO hashes it
        if (!$ok) throw new \Exception('Failed to create new user!');

        // Log the user in (session)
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

// --- GET /logout ---
$routes['logout'] = $routes['/logout'] = function(): HTTPRenderer {
    if (!Authenticate::isLoggedIn()) {
        FlashData::setFlashData('error', 'Already logged out.');
        return new RedirectRenderer('random/part');
    }
    Authenticate::logoutUser();
    FlashData::setFlashData('success', 'Logged out.');
    return new RedirectRenderer('random/part');
};

