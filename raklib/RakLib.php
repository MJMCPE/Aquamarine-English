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

namespace raklib;

abstract class RakLib{
	/**
	 * Default vanilla RakNet protocol version that this library implements. Things using RakLib can override this
	 * protocol version with something different.
	 */
	public const DEFAULT_PROTOCOL_VERSION = 8;

	public const VERSION = "0.15.0";

	/** Regular RakNet uses 10 by default. MCPE uses 20. Configure this value as appropriate. */
	public static int $SYSTEM_ADDRESS_COUNT = 20;
}
