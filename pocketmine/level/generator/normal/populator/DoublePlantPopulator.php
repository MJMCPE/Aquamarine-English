<?php

/*
 *      ___                                          _
 *    /   | ____ ___  ______ _____ ___  ____ ______(_)___  ___
 *   / /| |/ __ `/ / / / __ `/ __ `__ \/ __ `/ ___/ / __ \/ _ \
 *  / ___ / /_/ / /_/ / /_/ / / / / / / /_/ / /  / / / / /  __/
 * /_/  |_\__, /\__,_/\__,_/_/ /_/ /_/\__,_/_/  /_/_/ /_/\___/
 *          /_/
 *
 * Author - MaruselPlay
 * VK - https://vk.com/maruselplay
 *
 *
 */

namespace pocketmine\level\generator\normal\populator;

use pocketmine\level\generator\normal\populator\SurfaceBlockPopulator;
use pocketmine\level\generator\normal\populator\helper\EnsureCover;
use pocketmine\level\generator\normal\populator\helper\EnsureGrassBelow;
use pocketmine\level\generator\normal\populator\helper\PopulatorHelpers;
use pocketmine\block\Block;
use pocketmine\level\format\Chunk;
use pocketmine\utils\Random;

class DoublePlantPopulator extends SurfaceBlockPopulator {

	private $type;

    public function __construct(int $type)    {
        $this->type = $type;
    }

    protected function canStay(int $x, int $y, int $z, Chunk $chunk) : bool {
        return EnsureCover::ensureCover($x, $y, $z, $chunk) && EnsureCover::ensureCover($x, $y + 1, $z, $chunk) && EnsureGrassBelow::ensureGrassBelow($x, $y, $z, $chunk);
    }

    protected function getBlockId(int $x, int $z, Random $random, Chunk $chunk) : int {
        return Block::DOUBLE_PLANT;
    }

    protected function placeBlock(int $x, int $y, int $z, int $id, Chunk $chunk, Random $random) : void {
        $chunk->setBlock($x, $y, $z, $id, $this->type);
        $chunk->setBlock($x, $y + 1, $z, $id, $this->type);
    }

}
