<?php foreach ($data as $row) : ?>
    <div class="datarow">
        <div class="brandreceiveresult"><?=$row['label']?></div>
        <div class="brandreceiveresultvalue"><?=MoneyOutput($row['total'])?></div>
        <?php for ($i=1;$i<=5;$i++) : ?>
            <div class="brandvalueweekday"><?=$row[$i]?></div>
        <?php endfor; ?>
        <div class="brandvalueweekend"><?=$row['6']?></div>
        <div class="brandvalueweekend"><?=$row['0']?></div>
    </div>
<?php endforeach; ?>
