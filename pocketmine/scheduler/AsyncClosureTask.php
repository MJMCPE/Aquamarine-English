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

 /*
 	*
	* NOT YET COMPLETE!
	*
	*/

namespace pocketmine\scheduler;

use pocketmine\Server;
use pocketmine\utils\MainLogger;
use pocketmine\thread\{ThreadSafeClosure, Worker};
use pmmp\thread\{ThreadSafeClosure, Thread, Runnable};
use function igbinary_serialize;
use function igbinary_unserialize;
use Closure;

class AsyncClosureTask extends AsyncTask{

	public ThreadSafeClosure $closure;

	public function __construct(Closure $asyncClosure, Closure $onCompletionClosure = null){
		$this->closure = new ThreadSafeClosure($asyncClosure);

		if($onCompletionClosure !== null){
			$onCompletionClosure = Closure::bind($onCompletionClosure, $this);
			$this->storeLocal($onCompletionClosure);
		}
	}

	public function onRun(): void{
		$this->closure->execute();
	}

	public function onCompletion(Server $server): void{
		$closure = $this->fetchLocal();
		if($closure === null){
			return;
		}
		($closure)($server);
	}
}
