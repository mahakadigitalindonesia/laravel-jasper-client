<?php

namespace Mdigi\LaravelJasper\Facades;

use Illuminate\Support\Facades\Facade;
use Mdigi\LaravelJasper\JasperServiceProvider;

class Jasper extends Facade
{
    protected static function getFacadeAccessor()
    {
        return JasperServiceProvider::CONTAINER_KEY;
    }
}

