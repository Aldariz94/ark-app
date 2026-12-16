<?php

namespace App\Exceptions;

use DomainException;

/** Una regla de negocio de la administración de usuarios impide la operación (el mensaje es apto para mostrar). */
class ReglaDeUsuarios extends DomainException {}
