<?php

/**
 *
 *      ___                                          _
 *    /   | ____ ___  ______ _____ ___  ____ ______(_)___  ___
 *   / /| |/ __ `/ / / / __ `/ __ `__ \/ __ `/ ___/ / __ \/ _ \
 *  / ___ / /_/ / /_/ / /_/ / / / / / / /_/ / /  / / / / /  __/
 * /_/  |_\__, /\__,_/\__,_/_/ /_/ /_/\__,_/_/  /_/_/ /_/\___/
 *          /_/
 *
 * @author - MaruselPlay
 * @link https://vk.com/maruselplay
 * @link https://github.com/MaruselPlay
 *
 *
 */

declare(strict_types=1);

namespace pocketmine\thread;

use pmmp\thread\ThreadSafe;
use Closure;

final class ThreadSafeClosure extends ThreadSafe{
	private Closure $closure;

	public function __construct(Closure $closure, Object $object = null){
		$closure = Closure::bind($closure, $object === null ? $this : $object);
		$this->closure = $closure;
	}

	public function getClosure(): Closure{
		return $this->closure;
	}

	/**
	 * @deprecated Use bindToAndExecute() instead
	 */
	public function execute(mixed ...$args): mixed{
		return ($this->closure)(...$args);
	}

	public function bindToAndExecute(Object $newThis, mixed ...$args): mixed{
		$closure = Closure::bind($this->closure, $newThis);
		return $closure(...$args);
	}
}
