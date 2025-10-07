<?php
namespace Database\DataAccess;

use Database\DataAccess\Implementations\ComputerPartDAOImpl;
use Database\DataAccess\Implementations\ComputerPartDAOMemcachedImpl;
use Database\DataAccess\Implementations\PostDAOImpl;
use Database\DataAccess\Implementations\PostDAOMemcachedImpl;
use Database\DataAccess\Interfaces\ComputerPartDAO;
use Database\DataAccess\Interfaces\PostDAO;
use Helpers\Settings;

class DAOFactory
{
    public static function getComputerPartDAO(): ComputerPartDAO {
        $driver = Settings::env('DATABASE_DRIVER');
        return match ($driver) {
            'memcached' => new ComputerPartDAOMemcachedImpl(),
            default     => new ComputerPartDAOImpl(),
        };
    }

    public static function getPostDAO(): PostDAO {
        $driver = Settings::env('DATABASE_DRIVER');
        return match ($driver) {
            'memcached' => new PostDAOMemcachedImpl(),
            default     => new PostDAOImpl(),
        };
    }
}

