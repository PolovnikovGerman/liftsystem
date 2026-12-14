<select class="shipaddresrushlist">
    <?php foreach ($rushlists as $rushlist) : ?>
        <option value="<?=$rushlist['id']?>" <?=$rushlist['current']==1 ? 'selected="selected"' : ''?>><?=$rushlist['list']?></option>
    <?php endforeach; ?>
</select>
