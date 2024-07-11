<?php

namespace pocketmine\block;

class UndyedShulkerBox extends ShulkerBox{
    protected int $id = self::UNDYED_SHULKER_BOX;

    public function getName(): string{
        return "Undyed Shulker Box";
    }
}
