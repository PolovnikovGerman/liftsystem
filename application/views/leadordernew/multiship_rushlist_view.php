<select class="multishipaddresrushlist inpt_border" <?=$edit==0 ? 'disabled="disabled"' : ''?>>
    <?php foreach ($rushlists as $rushlist) : ?>
        <option value="<?=$rushlist['id']?>" <?=$rushlist['id']==$rush_idx ? 'selected="selected"' : ''?>><?=$rushlist['list']?></option>
    <?php endforeach; ?>
</select>
