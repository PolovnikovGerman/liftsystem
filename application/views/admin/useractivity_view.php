<input type="hidden" id="useractivitytotal" value="<?=$total?>"/>
<input type="hidden" id="useractivityperpage" value="100"/>
<div class="historypage_contant">
    <div class="datarow">
        <div class="histpagetop_date">
            <div class="histpagetop_label">Display:</div>
            <input type="text" name="histpagetop_date_from" id="histpage_datebgn" placeholder="12/01/2026"/>
            <label for="histpage_dateend">to</label>
            <input type="text" name="histpagetop_date_to"  id="histpage_dateend" placeholder="12/06/2026"/>
        </div>
        <div class="histpagetop_user">
            <div class="histpagetop_label">User:</div>
            <select id="histpage_user">
                <option value=""></option>
                <?php foreach ($users as $user):?>
                <option value="<?=$user['user_id']?>"><?=$user['user_name']?></option>
                <?php endforeach;?>
            </select>
        </div>
        <div class="histpagetop_events">
            <input type="text" name="histpagetop_events" placeholder="Enter order #, lead #, quote #, etc"/>
        </div>
        <div class="histpagetop_buttons">
            <div class="histpagetop_btn" id="historysearchbtn">Search It</div>
            <div class="histpagetop_btn" id="historyclearbtn">Clear</div>
        </div>
    </div>
    <div class="datarow"><div class="useractivityPagination">&nbsp;</div>
    </div>
    <div class="datarow">
        <div class="histpagetbl">
            <div class="histpagetbl_header">
                <div class="histpagetbl_tr">
                    <div class="histpagebl_td histpagetbl_date">Date / Time</div>
                    <div class="histpagebl_td histpagetbl_user">User</div>
                    <div class="histpagebl_td histpagetbl_action">Action</div>
                    <div class="histpagebl_td histpagetbl_deteils">&nbsp;</div>
                </div>
            </div>
            <div class="histpagetbl_body" id="histpagetbl_body"></div>
        </div>
    </div>
</div>
