<?php if (count($data)==0) : ?>
    <div class="histpagetbl_tr whitedatarow">
        <div class="histpagebl_td histpagetbl_emptydata">No data found</div>
    </div>
<?php else : ?>
<?php $numpp=0;?>
<?php $curdat = '';?>
<?php foreach ($data as $row) : ?>
    <?php $topsepar = ''; ?>
    <?php if ($curdat != $row['action_date']) : ?>
        <?php if ($curdat != '') : ?>
        <?php $topsepar = 'topseparate'; ?>
        <?php endif; ?>
        <?php $curdat = $row['action_date']; ?>
    <?php endif;?>
    <div class="histpagetbl_tr <?=$numpp%2==0 ? 'whitedatarow' : 'greydatarow'?> <?=$topsepar?>">
        <div class="histpagebl_td histpagetbl_date"><?=$row['action_time']?></div>
        <div class="histpagebl_td histpagetbl_user"><?=$row['user_name']?></div>
        <div class="histpagebl_td histpagetbl_action truncateoverflowtext"><?=$row['action']?></div>
        <div class="histpagebl_td histpagetbl_deteils">
            <?php if($row['details']==1) : ?>
                <div class="btn_actiondetails" data-action="<?=$row['user_activity_id']?>">[details]</div>
            <?php else : ?>
                &nbsp;
            <?php endif; ?>
        </div>
    </div>
    <?php $numpp++;?>
<?php endforeach ?>
<?php endif; ?>
