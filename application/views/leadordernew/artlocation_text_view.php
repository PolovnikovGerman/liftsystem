<div class="artbox_number"><?=$artlocation['art_ordnum']?>.</div>
<div class="artbox_locationtitle" data-artloc="<?=$artlocation['artwork_art_id']?>" data-arttype="<?=$artlocation['art_type']?>"><?=$artlocation['artlabel']?></div>
<?php if ($edit==1) : ?>
<div class="artbox_iconfile customtext <?=empty($artlocation['customer_text']) ? '' : 'notempty'?>" data-artloc="<?=$artlocation['artwork_art_id']?>">
    <i class="fa fa-file-text" aria-hidden="true"></i>
</div>
<?php else : ?>
    <div class="artbox_iconfile customtext <?=empty($artlocation['customer_text']) ? '' : 'notempty'?>" data-artloc="<?=$artlocation['artwork_art_id']?>"
         data-event="hover" data-css="proofdetailsballonbox" data-bgcolor="#FFFFFF" data-bordercolor="#000" data-position="left" data-textcolor="#000"
         data-balloon="<?=$artlocation['customer_text']?>" data-timer="4000" data-delay="1000">
        <i class="fa fa-file-text" aria-hidden="true"></i>
    </div>
<?php endif; ?>
<div class="artbox_rush <?=$edit==1 ? '' : 'unactive'?>">
    <input type="checkbox" class="artlockdata" data-artloc="<?=$artlocation['artwork_art_id']?>" <?=$artlocation['rush']==1 ? 'checked' : ''?> <?=$edit==0 ? 'disabled' : ''?>/>
    <label>RUSH</label>
</div>
<div class="artbox_font <?=$edit==1 ? '' : 'unactive'?>">
    <span class="artboxfontinpt <?=$edit==1 ? 'active' : ''?>" data-artloc="<?=$artlocation['artwork_art_id']?>"><i class="fa fa-square-o"></i></span>&nbsp;<span>FONT</span>
</div>
<?php if ($edit==1) : ?>
    <div class="artbox_remove" data-artloc="<?=$artlocation['artwork_art_id']?>" data-arttype="<?=$artlocation['art_type']?>">[&mdash;]</div>
<?php endif; ?>