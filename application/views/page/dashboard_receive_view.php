<?php foreach ($data as $key => $value) : ?>
<?php if ($key!='total' && $value!=0) : ?>
    <div class="datarow">
        <div class="brandreceiveresult"><?=receivetype($key)?></div><div class="brandreceiveresultvalue"><?=MoneyOutput($value)?></div>
    </div>
<?php endif;?>
<?php endforeach; ?>
