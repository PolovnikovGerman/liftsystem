<div class="datarow multishipadressdata">
    <div class="numpp"><?=$numpp?>.</div>
    <div class="qtylabel">QTY:</div>
    <div class="qtyvalue">
        <input type="text" <?=$edit==0 ? 'readonly="readonly"' : ''?> value="<?=$address['item_qty']?>" data-address="<?=$address['order_shipaddr_id']?>" class="shipaddrqty inpt_border" data-fldname="item_qty"/>
    </div>
    <div class="orderitemqty">of <?=$total_itemqty?></div>
    <?php if ($edit==1) : ?>
        <div class="shipadrtrash" data-address="<?=$address['order_shipaddr_id']?>">
            [&mdash;]
        </div>
    <?php endif; ?>
</div>
<div class="shiptax_body">
    <div class="shiptax_bodyleft">
        <div class="shipblinddatainput">
            <input type="checkbox" class="shipblindinpt" data-address="<?=$address['order_shipaddr_id'] ?>" data-fldname="ship_blind" <?=$edit==0 ? 'disabled="disabled"' : ''?> <?=($address['ship_blind']==1 ? 'checked="checked"' : '')?> />
            <span>BLIND</span>
        </div>
        <div class="inptaddress_country">
            <select class="shipaddressdat" name="shipadrcntr" data-address="<?= $address['order_shipaddr_id'] ?>"
                    data-fld="country_id" <?=$edit==0 ? 'disabled' : '' ?>>
                <option value="">Select country</option>
                <?php foreach ($countries as $country) : ?>
                    <option value="<?= $country['country_id'] ?>" <?= $country['country_id'] == $address['country_id'] ? 'selected' : '' ?>><?= $country['country_name'] ?></option>
                <?php endforeach; ?>
            </select>
            <input type="hidden" id="multishipcntcode<?=$address['order_shipaddr_id']?>" name="shipordercntcode" value="<?=$address['out_country']?>"/>
        </div>
        <div class="shipaddress_box">
            <div class="copyaddress" data-addresstype="shipping" data-address="<?=$address['order_shipaddr_id'] ?>"><i class="fa fa-clone" aria-hidden="true"></i></div>
            <textarea class="fulladdressview" data-addresstype="shipping" data-address="<?=$address['order_shipaddr_id'] ?>"><?=$shipaddress?></textarea>
            <input class="inpt_addressarea inptaddress_name" type="text" name="shipname" <?=$edit==0 ? 'readonly="readonly"' : ''?>
                   placeholder="Contact Name" data-address="<?= $address['order_shipaddr_id'] ?>" data-fld="ship_contact"
                   value="<?= $address['ship_contact'] ?>"/>
            <input class="inpt_addressarea inptaddress_company" type="text" name="shipcompany" <?=$edit==0 ? 'readonly="readonly"' : ''?>
                   placeholder="Company" data-address="<?= $address['order_shipaddr_id'] ?>" data-fld="ship_company"
                   value="<?= $address['ship_company'] ?>"/>
            <input class="inpt_addressarea multiaddresline inptaddress_addressline" type="text" name="shipaddr1" <?=$edit==0 ? 'readonly="readonly"' : ''?>
                   placeholder="Address Line 1" data-address="<?= $address['order_shipaddr_id'] ?>" data-fld="ship_address1" id="multishipadr<?=$address['order_shipaddr_id']?>"
                   value="<?= $address['ship_address1'] ?>"/>
            <input class="inpt_addressarea inptaddress_addressline" type="text" name="shipaddr2" <?=$edit==0 ? 'readonly="readonly"' : ''?>
                   placeholder="Address Line 2" data-address="<?= $address['order_shipaddr_id'] ?>" data-fld="ship_address2"
                   value="<?= $address['ship_address2'] ?>"/>
            <input class="inpt_addressarea inptaddress_city" type="text" name="shipcity" <?=$edit==0 ? 'readonly="readonly"' : ''?>
                   placeholder="City" data-address="<?= $address['order_shipaddr_id'] ?>" data-fld="city"
                   value="<?= $address['city'] ?>"/>
            <div data-content='shipstateshow' data-address="<?= $address['order_shipaddr_id'] ?>">
                <?php if (count($states) > 0) : ?>
                    <select class="select_addressarea shipstateselect" data-address="<?= $address['order_shipaddr_id'] ?>" data-fld="state_id" <?=$edit==0 ? 'disabled' : ''?>>
                        <option value="">State</option>
                        <?php foreach ($states as $state) : ?>
                            <option value="<?= $state['state_id'] ?>" <?= $state['state_id'] == $address['state_id'] ? 'selected="selected"' : '' ?>><?= $state['state_code'] ?></option>
                        <?php endforeach; ?>
                    </select>
                <?php endif; ?>
            </div>
            <input class="inpt_addressarea inptaddress_zipcode" type="text" name="shipzip" <?=$edit==0 ? 'readonly="readonly"' : ''?>
                   placeholder="Zip Code" data-address="<?= $address['order_shipaddr_id'] ?>" data-fld="zip"
                   value="<?= $address['zip'] ?>"/>
        </div>
    </div>
    <div class="shiptax_bodyright">
        <div class="shiptax_topright">
            <div class="shiptax_groupdates">
                <div class="groupdates_block">
                    <div class="groupdates_title">Ships on:</div>
                    <div class="groupdates_box" data-fld="shipdate"><?=empty($shipping['shipdate']) ? '' : date('M j', $shipping['shipdate'])?></div>
                </div>
                <div class="groupdates_block">
                    <div class="groupdates_title">Arives on:</div>
                    <div class="groupdates_box" data-fld="arrive_date" data-address="<?=$address['order_shipaddr_id']?>"><?=empty($address['arrive_date']) ? '' : date('M j', $address['arrive_date'])?></div>
                </div>
                <div class="groupdates_block">
                    <div class="groupdates_title">Event Date:</div>
                    <div class="groupdates_box" data-fld="event_date"><?=empty($shipping['event_date']) ? '&nbsp;' : date('M j', $shipping['event_date'])?></div>
                </div>
            </div>
        </div>
        <div class="shiptax_bottomright">
            <div class="shiptax_info">
                <div class="infoshiptax_row">
                    <div class="infoshiptax_pricebox">
                        <?php if ($edit==0) : ?>
                            <?=empty($shipping['arrive_date']) ? '&nbsp;' : date('m/d/Y', $address['arrive_date'])?>
                        <?php else : ?>
                            <input type="text" class="inptpaymentdata salesarrivedate" data-address="<?=$address['order_shipaddr_id']?>" data-fld="arrive_date" value="<?=empty($address['arrive_date']) ? '&nbsp;' : date('m/d/Y', $address['arrive_date'])?>"/>
                        <?php endif; ?>
                    </div>
                    <div class="infoshiptax_title">Arrival Date:</div>
                </div>
                <div class="infoshiptax_row">
                    <div class="infoshiptax_pricebox">
                        <?php if ($edit==0) : ?>
                            <?=MoneyOutput($address['shipping'])?>
                        <?php else : ?>
                            <input type="text" class="inptpaymentdata shiptaxvalueinpt" data-address="<?=$address['order_shipaddr_id']?>" data-fld="shipping" value="<?=$address['shipping']?>"/>
                        <?php endif; ?>
                    </div>
                    <div class="infoshiptax_title">Shipping:</div>
                    <div class="infoshiptax_area shipaddrescostarea" data-address="<?=$address['order_shipaddr_id']?>">
                        <?php if ($edit==0) : ?>
                            <?php foreach ($address['shipping_costs'] as $shipping_cost) : ?>
                                <?php if ($shipping_cost['current'] == 1) : ?>
                                    <div class="infoshiptax_infotext">[ <?=$shipping_cost['shipping_method']?> - <?=MoneyOutput($shipping_cost['shipping_cost'])?> -
                                        <span class="bluetxt"><?=date('D - M j', $shipping_cost['arrive_date'])?></span> ] -</div>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        <?php else : ?>
                            <?php if (isset($address['shipping_costs']) && count($address['shipping_costs']) > 0) : ?>
                                <?php $this->load->view('leadordernew/shiprates_view', ['address' => $address['order_shipaddr_id'],'shipcosts' => $address['shipping_costs']]) ?>
                            <?php endif; ?>
                        <?php endif;?>
                    </div>
                </div>
                <div class="infoshiptax_row">
                    <div class="infoshiptax_pricebox">
                        <?php if ($edit==0) : ?>
                            <?=MoneyOutput($address['sales_tax'])?>
                        <?php else: ?>
                            <input type="text" class="inptpaymentdata shiptaxvalueinpt" readonly="readonly" data-address="<?=$address['order_shipaddr_id']?>" data-fld="sales_tax" value="<?=$address['sales_tax']?>"/>
                        <?php endif; ?>
                    </div>
                    <div class="infoshiptax_title">Sale Tax:</div>
                    <div class="infoshiptax_area shipaddrestaxarea" data-address="<?=$address['order_shipaddr_id']?>">
                        <?php $this->load->view('leadordernew/tax_data_view',['edit' => $edit, 'address' => $address])?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
