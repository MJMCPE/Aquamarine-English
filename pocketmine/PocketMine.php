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

namespace {
	const INT32_MIN = -0x80000000;
	const INT32_MAX = 0x7fffffff;

	function safe_var_dump(){
		static $cnt = 0;
		foreach(func_get_args() as $var){
			switch(true){
				case is_array($var):
					echo str_repeat("  ", $cnt) . "array(" . count($var) . ") {" . PHP_EOL;
					foreach($var as $key => $value){
						echo str_repeat("  ", $cnt + 1) . "[" . (is_int($key) ? $key : '"' . $key . '"') . "]=>" . PHP_EOL;
						++$cnt;
						safe_var_dump($value);
						--$cnt;
					}
					echo str_repeat("  ", $cnt) . "}" . PHP_EOL;
					break;
				case is_int($var):
					echo str_repeat("  ", $cnt) . "int(" . $var . ")" . PHP_EOL;
					break;
				case is_float($var):
					echo str_repeat("  ", $cnt) . "float(" . $var . ")" . PHP_EOL;
					break;
				case is_bool($var):
					echo str_repeat("  ", $cnt) . "bool(" . ($var ? "true" : "false") . ")" . PHP_EOL;
					break;
				case is_string($var):
					echo str_repeat("  ", $cnt) . "string(" . strlen($var) . ") \"$var\"" . PHP_EOL;
					break;
				case is_resource($var):
					echo str_repeat("  ", $cnt) . "resource() of type (" . get_resource_type($var) . ")" . PHP_EOL;
					break;
				case is_object($var):
					echo str_repeat("  ", $cnt) . "object(" . get_class($var) . ")" . PHP_EOL;
					break;
				case is_null($var):
					echo str_repeat("  ", $cnt) . "NULL" . PHP_EOL;
					break;
			}
		}
	}

	function dummy(){

	}
}

namespace pocketmine {

	use pocketmine\utils\{MainLogger, ServerKiller, Terminal, Timezone, Utils};
	use pocketmine\wizard\Installer;
	use pocketmine\thread\{ThreadManager, Thread};
	use raklib\RakLib;

	const NAME = "Aquamarine";
	const VERSION = "1.1.2-private release";
	const API_VERSION = "3.0.1";
	const CODENAME = "vk.com/aquamarine.team";
	const GENISYS_API_VERSION = "2.0.0";

	const MIN_PHP_VERSION = "8.2.0";

	/**
	 * @param string $message
	 * @return void
	 */
	function critical_error($message){
		echo "[ERROR] $message" . PHP_EOL;
	}

	/*
	 * Startup code. Do not look at it, it may harm you.
	 * Most of them are hacks to fix date-related bugs, or basic functions used after this
	 * This is the only non-class based file on this project.
	 * Enjoy it as much as I did writing it. I don't want to do it again.
	 */

	 if (version_compare(MIN_PHP_VERSION, PHP_VERSION) > 0) {
 		echo "[CRITICAL] You must use PHP >= " . MIN_PHP_VERSION . ", wwhile you have " . PHP_VERSION . PHP_EOL;
 		echo "[CRITICAL] Please use the installer provided on the homepage." . PHP_EOL;
 		exit(1);
 	}

 	if (!extension_loaded("pmmpthread")) {
 		echo "[CRITICAL] Unable to find the pmmpthread extension." . PHP_EOL;
 		echo "[CRITICAL] Please use the installer provided on the homepage." . PHP_EOL;
 		exit(1);
 	}

	if(!extension_loaded("phar")){
		echo "[CRITICAL] Unable to find the Phar extension." . PHP_EOL;
		echo "[CRITICAL] Please use the installer provided on the homepage, or update to a newer PHP version." . PHP_EOL;
		exit(1);
	}

	if(\Phar::running(true) !== ""){
		define('pocketmine\PATH', \Phar::running(true) . "/");
	}else{
		define('pocketmine\PATH', dirname(__FILE__, 3) . DIRECTORY_SEPARATOR);
	}

	if(!class_exists("ThreadSafeClassLoader", false)){
		if(!is_file(\pocketmine\PATH . "src/spl/ThreadSafeClassLoader.php")){
			exit(1);
		}
		require_once(\pocketmine\PATH . "src/spl/ThreadSafeClassLoader.php");
	}

	$autoloader = new \ThreadSafeClassLoader();
	$autoloader->addPath("\\", \pocketmine\PATH . "src");
	$autoloader->addPath("\\", \pocketmine\PATH . "src" . DIRECTORY_SEPARATOR . "spl");
  $autoloader->addPath("src", \pocketmine\PATH . "src");
  $autoloader->addPath("pocketmine", \pocketmine\PATH . "src" . DIRECTORY_SEPARATOR . "pocketmine");
	$autoloader->addPath("raklib", \pocketmine\PATH . "src" . DIRECTORY_SEPARATOR . "raklib");
	$autoloader->addPath("spl", \pocketmine\PATH . "src" . DIRECTORY_SEPARATOR . "spl");

	$autoloader->register();

	error_reporting(-1);

	set_error_handler([Utils::class, 'errorExceptionHandler']);

	if(!class_exists(RakLib::class)){
		echo "[CRITICAL] Unable to find the RakLib library." . PHP_EOL;
		echo "[CRITICAL] Please use provided builds or clone the repository recursively." . PHP_EOL;
		exit(1);
	}

	ini_set("allow_url_fopen", '1');
	ini_set("display_errors", '1');
	ini_set("display_startup_errors", '1');
	ini_set("default_charset", "utf-8");

	ini_set("memory_limit", '-1');

	define('pocketmine\RESOURCE_PATH', \pocketmine\PATH . 'src' . DIRECTORY_SEPARATOR . 'pocketmine' . DIRECTORY_SEPARATOR . 'resources' . DIRECTORY_SEPARATOR);

	$opts = getopt("", ["data:", "plugins:", "no-wizard", "enable-ansi", "disable-ansi"]);

	define('pocketmine\DATA', isset($opts["data"]) ? $opts["data"] . DIRECTORY_SEPARATOR : realpath(getcwd()) . DIRECTORY_SEPARATOR);
	define('pocketmine\PLUGIN_PATH', isset($opts["plugins"]) ? $opts["plugins"] . DIRECTORY_SEPARATOR : realpath(getcwd()) . DIRECTORY_SEPARATOR . "plugins" . DIRECTORY_SEPARATOR);

	if(!file_exists(\pocketmine\DATA)){
		mkdir(\pocketmine\DATA, 0777, true);
	}

	$lockFile = fopen(\pocketmine\DATA . 'server.lock', "a+b");
	if($lockFile === false){
		critical_error("Unable to open server.lock file. Please check that the current user has read/write permissions to it.");
		exit(1);
	}
	define('pocketmine\LOCK_FILE', $lockFile);
	if(!flock(\pocketmine\LOCK_FILE, LOCK_EX | LOCK_NB)){
		//wait for a shared lock to avoid race conditions if two servers started at the same time - this makes sure the
		//other server wrote its PID and released exclusive lock before we get our lock
		flock(\pocketmine\LOCK_FILE, LOCK_SH);
		$pid = stream_get_contents(\pocketmine\LOCK_FILE);

		echo "[CRITICAL] Another Aquamarine instance (PID $pid) is already using this folder (" . realpath(\pocketmine\DATA) . ")." . PHP_EOL;
		echo "[CRITICAL] Please stop the other server first before running a new one." . PHP_EOL;
		exit(1);
	}
	ftruncate(\pocketmine\LOCK_FILE, 0);
	fwrite(\pocketmine\LOCK_FILE, (string) getmypid());
	fflush(\pocketmine\LOCK_FILE);
	flock(\pocketmine\LOCK_FILE, LOCK_SH); //prevent acquiring an exclusive lock from another process, but allow reading

	//Logger has a dependency on timezone
	$tzError = Timezone::init();

	if(isset($opts["enable-ansi"])){
		Terminal::init(true);
	}elseif(isset($opts["disable-ansi"])){
		Terminal::init(false);
	}else{
		Terminal::init();
	}

	ThreadManager::init();
  $logger = new MainLogger(\pocketmine\DATA . "server.log");
  $logger->registerStatic();
	foreach($tzError as $e){
		$logger->warning($e);
	}
	unset($tzError);

	$errors = 0;

	if(PHP_INT_SIZE < 8){
		critical_error("Running " . \pocketmine\NAME . " with 32-bit systems/PHP is no longer supported.");
		critical_error("Please upgrade to a 64-bit system, or use a 64-bit PHP binary if this is a 64-bit system.");
		exit(1);
	}

	if(php_sapi_name() !== "cli"){
		$logger->critical("You must run " . \pocketmine\NAME . " using the CLI.");
		++$errors;
	}

	if(!extension_loaded("sockets")){
		$logger->critical("Unable to find the Socket extension.");
		++$errors;
	}

	$pmmpthread_version = phpversion("pmmpthread");
	if(version_compare($pmmpthread_version, "6.0.0-beta1") < 0 || version_compare($pmmpthread_version, "7.0.0") >= 0){
		$logger->critical("pmmpthread ^6.0.0 is required, while you have $pmmpthread_version.");
		++$errors;
	}
	$logger->info("Running pmmpthread ".$pmmpthread_version);

	if(extension_loaded("leveldb")){
		$leveldb_version = phpversion("leveldb");
		if(version_compare($leveldb_version, "0.2.0") < 0){
			$logger->critical("php-leveldb >= 0.2.0 is required, while you have $leveldb_version");
			++$errors;
		}
	}

	if(extension_loaded("pocketmine")){
		if(version_compare(phpversion("pocketmine"), "0.0.1") < 0){
			$logger->critical("You have the native PocketMine extension, but your version is lower than 0.0.1.");
			++$errors;
		}elseif(version_compare(phpversion("pocketmine"), "0.0.4") > 0){
			$logger->critical("You have the native PocketMine extension, but your version is higher than 0.0.4.");
			++$errors;
		}
	}

	if(extension_loaded("xdebug")){
		$logger->warning("You are running " . \pocketmine\NAME . " with xdebug enabled. This has a major impact on performance.");
	}

	if(!extension_loaded("chunkutils2")){
		$logger->warning("ChunkUtils extension is missing. Anvil-format worlds will experience degraded performance.");
	}

	if(!extension_loaded("encoding")){
		$logger->notice("Unable to find the encoding extension.");
		//++$errors;
	}

	if(!extension_loaded("libdeflate")){
		$logger->critical("Unable to find the libdeflate extension.");
		++$errors;
	}

	if(!extension_loaded("curl")){
		$logger->critical("Unable to find the cURL extension.");
		++$errors;
	}

	if(!extension_loaded("mbstring")){
		$logger->critical("Unable to find the Multibyte String extension.");
		++$errors;
	}

	if(!extension_loaded("yaml")){
		$logger->critical("Unable to find the YAML extension.");
		++$errors;
	}

	if(!extension_loaded("zlib")){
		$logger->critical("Unable to find the Zlib extension.");
		++$errors;
	}

	if($errors > 0){
		$logger->critical("Please update or recompile PHP.");
		$logger->shutdown();
		$logger->join();
		exit(1); //Exit with error
	}

	if(file_exists(\pocketmine\PATH . ".git/HEAD")){ //Found Git information!
		$ref = trim(file_get_contents(\pocketmine\PATH . ".git/HEAD"));
		if(preg_match('/^[0-9a-f]{40}$/i', $ref)){
			define('pocketmine\GIT_COMMIT', strtolower($ref));
		}elseif(substr($ref, 0, 5) === "ref: "){
			$refFile = \pocketmine\PATH . ".git/" . substr(trim(file_get_contents(\pocketmine\PATH . ".git/HEAD")), 5);
			if(is_file($refFile)){
				define('pocketmine\GIT_COMMIT', strtolower(trim(file_get_contents($refFile))));
			}
		}
	}
	if(!defined('pocketmine\GIT_COMMIT')){
		define('pocketmine\GIT_COMMIT', "0000000000000000000000000000000000000000");
	}

	@define("INT32_MASK", is_int(0xffffffff) ? 0xffffffff : -1);
	@ini_set("opcache.mmap_base", bin2hex(random_bytes(8))); //Fix OPCache address errors

	if(!file_exists(\pocketmine\DATA . "server.properties") and !isset($opts["no-wizard"])){
		$installer = new Installer();
		if(!$installer->run()){
			$logger->shutdown();
			$logger->join();
			exit(-1);
		}
	}

	if(\Phar::running(true) === ""){
		$logger->warning("Non-packaged " . \pocketmine\NAME . " installation detected. Consider using a phar in production for better performance.");
	}
	if(function_exists('opcache_get_status') && ($opcacheStatus = opcache_get_status(false)) !== false){
		$jitEnabled = $opcacheStatus["jit"]["on"] ?? false;
		if($jitEnabled !== false){
			$logger->warning(<<<'JIT_WARNING'


	--------------------------------------- ! WARNING ! ---------------------------------------
	You're using PHP 8.0 with JIT enabled. This provides significant performance improvements.
	HOWEVER, it is EXPERIMENTAL, and has already been seen to cause weird and unexpected bugs.
	Proceed with caution.
	If you want to report any bugs, make sure to mention that you are using PHP 8.0 with JIT.
	To turn off JIT, change `opcache.jit` to `0` in your php.ini file.
	-------------------------------------------------------------------------------------------
JIT_WARNING
);
		}
	}

	//TODO: move this to a Server field
	define('pocketmine\START_TIME', microtime(true));
	new Server($autoloader, $logger, \pocketmine\DATA, \pocketmine\PLUGIN_PATH);

	$logger->info("Stopping other threads");

	$killer = new ServerKiller(8);
	$killer->start(Thread::INHERIT_CONSTANTS);
	usleep(10000); //Fixes ServerKiller not being able to start on single-core machines

	$logger->shutdown();

	echo Terminal::$FORMAT_RESET . PHP_EOL;

	if(!flock(\pocketmine\LOCK_FILE, LOCK_UN)){
		echo "[CRITICAL] Failed to release the server.lock file.";
	}

	if(!fclose(\pocketmine\LOCK_FILE)){
		echo "[CRITICAL] Could not close server.lock resource.";
	}

	if(ThreadManager::getInstance()->stopAll() > 0){
		$logger->debug("Some threads could not be stopped, performing a force-kill");
		Utils::kill(getmypid());
	}else{
		exit(0);
	}

}
