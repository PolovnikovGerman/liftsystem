<select class="shipaddresratelist" data-address="<?=$address?>" data-fld="shipping_method">
    <?php foreach ($shipcosts as $shipping_cost) : ?>
        <option value="<?=$shipping_cost['order_shipcost_id']?>" <?=$shipping_cost['current']==1 ? 'selected="selected"' : ''?>>
            <?=$shipping_cost['shipping_method']?> - <?=MoneyOutput($shipping_cost['shipping_cost'])?> -
            <?=date('D - M j', $shipping_cost['arrive_date'])?>
        </option>
    <?php endforeach; ?>
</select>
