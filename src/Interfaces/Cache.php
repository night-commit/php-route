<?php

namespace NightCommit\PHP\Route\Interfaces;


interface Cache
{ 
    /**
    * @param string $name
    *
    * @return null|mixed
    */
    public function get(string $name): mixed;

    /**
    * @param string $name
    * @param mixed $value
    *
    * @return void
    */
    public function set(string $name, mixed $value): void;
}
