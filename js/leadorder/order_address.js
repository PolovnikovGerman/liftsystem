let adrOrderAutocomplete;
let shipOrdAutocomplete;
let adrOrder1Field;
let adrOrder2Field;

function initShipOrderAutocomplete() {
    adrOrder1Field = document.getElementById("shiporder_line1");
    // Shipping Address
    var shipcnt = $("#shipordercntcode").val();
    if (shipcnt == '') {
        shipcnt = ["us", "ca"];
    }
    shipOrdAutocomplete = new google.maps.places.Autocomplete(adrOrder1Field, {
        componentRestrictions: {country: shipcnt},
        fields: ["address_components", "geometry"],
        types: ["address"],
    })
    shipOrdAutocomplete.addListener('place_changed', fillOrderShipping);
}
function initBillOrderAutocomplete() {
    adrOrder2Field = document.getElementById('billorder_line1');
    // Billing Address
    var billcnt = $("#billordercntcode").val();
    if (billcnt=='') {
        billcnt = ["us", "ca"];
    }
    adrOrderAutocomplete = new google.maps.places.Autocomplete(adrOrder2Field, {
        componentRestrictions: { country: billcnt },
        fields: ["address_components", "geometry"],
        types: ["address"],
    });
    adrOrderAutocomplete.addListener("place_changed", fillOrderAddress);
}

function fillOrderAddress() {
    // Get the place details from the autocomplete object.
    const place = adrOrderAutocomplete.getPlace();
    placeOrderParse(place, 'billing');
}

function fillOrderShipping() {
    const place = shipOrdAutocomplete.getPlace();
    placeOrderParse(place, 'shipping');
}

function placeOrderParse(place, address_type) {
    let address1 = "";
    let postcode = "";
    let city = "";
    let state = "";
    let country = "";
    for (const component of place.address_components) {
        var componentType = component.types[0];
        if (component.types.length > 1 && componentType=='political') {
            componentType = component.types[1]
        }
        switch (componentType) {
            case "street_number": {
                address1 = `${component.long_name} ${address1}`;
                break;
            }
            case "route": {
                address1 += component.short_name;
                break;
            }
            case "postal_code": {
                postcode = `${component.long_name}${postcode}`;
                break;
            }
            case "neighborhood": {
                if (city=='') {
                    city = component.long_name;
                }
                break;
            }
            case "locality": {
                if (city=='') {
                    city = component.long_name;
                }
                break;
            }
            case "administrative_area_level_1": {
                state = component.short_name;
                break;
            }
            case "country": {
                country = component.long_name;
                break;
            }
            case "postal_town": {
                if (city=='') {
                    city = component.long_name;
                }
                break;
            }
            case "sublocality_level_1": {
                if (city=='') {
                    city = component.long_name;
                }
                break;
            }
        }
    }
    updateOrderAddress(address_type, address1, city, state, postcode, country);
}

function updateOrderAddress(address_type, address1, city, state, postcode, country) {
    var url='/leadordernew/update_autoaddress';
    var params = new Array();
    params.push({name: 'address_type', value: address_type});
    if (address_type=='shipping') {
        var shipadr = $("#shiporder_line1").data('address');
        params.push({name: 'shipadr', value: shipadr});
    }
    params.push({name: 'line_1', value: address1});
    params.push({name: 'city', value: city});
    params.push({name: 'state', value: state});
    params.push({name: 'zip', value: postcode});
    params.push({name: 'country', value: country});
    params.push({name: 'ordersession', value: $("input#ordersession").val()});
    $("#loader").show();
    $.post(url, params, function (response) {
        if (response.errors=='') {
            if (address_type=='billing') {
                $("select[data-fld='billing_country']").val(response.data.country);
                $("input.inpt_billaddressarea[data-fld='address_1']").val(response.data.address_1);
                $("input.inpt_billaddressarea[data-fld='city']").val(response.data.city);
                $("input.inpt_billaddressarea[data-fld='zip']").val(response.data.zip);
                $("div[data-content='bilstateshow']").empty();
                if (parseInt(response.data.bilstate)==1) {
                    if (parseInt(response.data.bilstate)==1) {
                        $("div[data-content='bilstateshow']").html(response.data.stateview);
                    }
                }
                $(".fulladdressview[data-addresstype='billing']").val(response.data.addresscopy);
                $("input.inpt_billaddressarea[data-fld='address_2']").focus().addClass('flashed');
                setTimeout(function() {
                    $("input.inpt_billaddressarea[data-fld='address_2']").removeClass('flashed');
                },5000);
            } else {
                $("input.inpt_addressarea[data-address='"+shipadr+"'][data-fld='ship_address1']").val(response.data.address_1);
                $("select.shipaddressdat[data-address='"+shipadr+"']").val(response.data.country);
                $("input.inpt_addressarea[data-address='"+shipadr+"'][data-fld='city']").val(response.data.city);
                $("input.inpt_addressarea[data-address='"+shipadr+"'][data-fld='zip']").val(response.data.zip);
                $("div[data-content='shipstateshow'][data-address='"+shipadr+"']").empty();
                if (parseInt(response.data.shipstate)==1) {
                    $("div[data-content='shipstateshow'][data-address='"+shipadr+"']").empty().html(response.data.stateview);
                } else {
                    $("div[data-content='shipstateshow'][data-address='"+shipadr+"']").empty().html('&nbsp;');
                }
                $(".fulladdressview[data-addresstype='shipping'][data-address='"+shipadr+"']").val(response.data.addresscopy);
                $("input.inpt_addressarea[data-address='"+shipadr+"'][data-fld='ship_address2']").focus().addClass('flashed');
                setTimeout(function() {
                    $("input.inpt_addressarea[data-address='"+shipadr+"'][data-fld='ship_address2']").removeClass('flashed');
                },5000);
            }
            if (parseInt(response.data.shipcount)==1) {
                // Update shipping cost
                // Totals
                $(".itemsubtotal_price").empty().html(response.data.item_subtotal);
                $(".balancedueblock").empty().html(response.data.total_due);
                $(".ordtotal_price").empty().html(response.data.order_revenue);
                $("#ordertotalprofit").empty().html(response.data.profit_content);
                // Shipping cost
                $("input[data-address='"+shipadr+"'][data-fld='shipping']").val(response.data.shipping);
                $("input[data-fld='rush_price']").val(response.data.rush_price);
                $("input[data-address='"+shipadr+"'][data-fld='sales_tax']").val(response.data.tax);
                // // Tax view
                if (response.data.taxview.length>0) {
                    $("#shiptaxarea").empty().html(response.data.taxview);
                }
                // Shipping Dates
                // $("div.shippingdatesarea").empty().html(response.data.shipdates_content);
                if (parseInt(response.data.cntshipadrr)==1) {
                    $(".groupdates_box[data-fld='shipdate']").empty().html(response.data.adrshipdate);
                    $(".groupdates_box[data-fld='arrive_date']").empty().html(response.data.adrarivedate);
                }
                if (parseInt(response.data.shipadmin)==1) {
                    $("#shipdate").val(response.data.ordshipdate);
                    $("#arrive_date").val(response.data.ordarivedate);
                } else {
                    $(".ord_datebox[data-fld='out_shipdate']").empty().html(response.data.ordshipdate);
                    $(".ord_datebox[data-fld='out_arrivedate']").empty().html(response.data.ordarivedate);
                }
                if (parseInt(response.data.viewrates)==1) {
                    $("#shipaddrescostarea").empty().html(response.data.shipcost);
                }
                // init_rushpast();
            }
            $("#loader").hide();
            update_locperiod(response);
            init_onlineleadorder_edit();
        } else {
            $("#loader").hide();
            show_error(response);
        }
    },'json');

}

function initMapMultiship() {
    var inputs = document.getElementsByClassName('multiaddresline');
    var autocompletes = [];
    var shipcnt;
    for (var i = 0; i < inputs.length; i++) {
        var adrid = inputs[i].id;
        console.log('Input ID '+adrid);
        var cntid = adrid.replace('multishipadr','');
        console.log('Address ID '+adrid);
        var codefld = '#multishipcntcode'+cntid;
        console.log('Country ID '+codefld);
        shipcnt = $(codefld).val();
        console.log('Country ID '+codefld+' Code '+shipcnt+'!');
        if (shipcnt == '') {
            shipcnt = ["us", "ca"];
        }
        var autocomplete = new google.maps.places.Autocomplete(inputs[i], {
            componentRestrictions: {country: shipcnt},
            fields: ["address_components", "geometry"],
            types: ["address"],
        });
        autocomplete.inputId = inputs[i].id;
        autocomplete.addListener('place_changed', fillIn);
        autocompletes.push(autocomplete);
    }
}

function fillIn() {
    console.log('Update Address '+this.inputId);
    var place = this.getPlace();
    placeMultishipParse(place, this.inputId);
}

function placeMultishipParse(place, adresid) {
    let address1 = "";
    let postcode = "";
    let city = "";
    let state = "";
    let country = "";
    for (const component of place.address_components) {
        var componentType = component.types[0];
        if (component.types.length > 1 && componentType=='political') {
            componentType = component.types[1];
        }
        switch (componentType) {
            case "street_number": {
                address1 = `${component.long_name} ${address1}`;
                break;
            }
            case "route": {
                address1 += component.short_name;
                break;
            }
            case "postal_code": {
                postcode = `${component.long_name}${postcode}`;
                break;
            }
            case "neighborhood": {
                if (city=='') {
                    city = component.long_name;
                }
                break;
            }
            case "locality": {
                if (city=='') {
                    city = component.long_name;
                }
                break;
            }
            case "administrative_area_level_1": {
                state = component.short_name;
                break;
            }
            case "country": {
                country = component.long_name;
                break;
            }
            case "postal_town": {
                city = component.long_name;
            }
        }
    }
    updateMultiAddress(adresid, address1, city, state, postcode, country);
}

function updateMultiAddress(adresid, address1, city, state, postcode, country) {
    var url='/leadordernew/update_autoaddressmulti'; // update_autoaddress  update_autoaddressmulti
    var shipadr = adresid.replace('multishipadr','');
    var params = new Array();
    params.push({name: 'address_type', value: 'shipping'});
    params.push({name: 'shipadr', value: shipadr});
    params.push({name: 'line_1', value: address1});
    params.push({name: 'city', value: city});
    params.push({name: 'state', value: state});
    params.push({name: 'zip', value: postcode});
    params.push({name: 'country', value: country});
    params.push({name:'ordersession', value: $("input#ordersession").val()});
    params.push({name:'shipsession', value: $("input#shipsession").val()});
    $("#loader").show();
    $.post(url, params, function (response) {
        if (response.errors=='') {
            $('div.multishippopuparea').find("input[data-address='"+shipadr+"'][data-fldname='ship_address1']").val(response.data.address_1);
            $('div.multishippopuparea').find("select.shipaddressdat[data-address='"+shipadr+"']").val(response.data.country);
            $('div.multishippopuparea').find("input.inptaddress_city[data-address='"+shipadr+"']").val(response.data.city);
            $('div.multishippopuparea').find("input.inptaddress_zipcode[data-address='"+shipadr+"']").val(response.data.zip);
            $('div.multishippopuparea').find("div[data-content='shipstateshow'][data-address='"+shipadr+"']").empty().html(response.data.stateview);
            $('div.multishippopuparea').find("textarea.fulladdressview[data-address='"+shipadr+"']").val(response.data.addresscopy);
            $('div.multishippopuparea').find("input[data-address='"+shipadr+"'][data-fldname='ship_address2']").focus().addClass('flashed');
            setTimeout(function (){
                $('div.multishippopuparea').find("input[data-address='"+shipadr+"'][data-fldname='ship_address2']").removeClass('flashed');
            },5000);
            if (parseInt(response.data.shipcount)==1) {
                // Update shipping cost
                $('div.multishippopuparea').find("div.shipaddrescostarea[data-address='"+shipadr+"']").empty().html(response.data.cost_view);
                $('div.multishippopuparea').find("input.shiptaxvalueinpt[data-address='"+shipadr+"'][data-fld='shipping']").val(response.data.shipping);
                $('div.multishippopuparea').find("input.shiptaxvalueinpt[data-address='"+shipadr+"'][data-fld='sales_tax']").val(response.data.tax);
                // Tax view
                // if (response.data.taxview.length>0) {
                $('div.multishippopuparea').find(".shipaddrestaxarea[data-address='"+shipadr+"']").find('infoshiptax_infotext').empty().html(response.data.taxview);
                // }
                // Shipping Dates
                // $("div.shippingdatesarea").empty().html(response.data.shipdates_content);
                $('div.multishippopuparea').find("input.salesarrivedate[data-address='"+shipadr+"']").val(response.data.arrivedate);
            }
            $("#loader").hide();
            update_locperiod(response);
            // $("input#loctimeout").val(response.data.loctime);
            show_multishipsave(response);
            show_addnewaddress(response);
            // init_onlineleadorder_edit();
            init_multiaddress_ship();
        } else {
            show_error(response);
        }
    },'json');
}