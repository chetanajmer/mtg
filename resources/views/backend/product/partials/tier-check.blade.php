    // A tier's margin and price stay in step: selling price per piece = Cost Price + margin % of the Cost Price
    function tierCostPrice(){
        return parseFloat($('input[name="price"]').val()) || 0;
    }

    function tierPriceFromMargin(cost, margin){
        return (cost * (1 + margin / 100)).toFixed(2);
    }

    function tierPricesFromPercent(){
        var cost = tierCostPrice();
        $('.tier-row').each(function(){
            var margin = parseFloat($(this).find('.tier-percent').val());
            if(cost > 0 && !isNaN(margin) && margin >= 0){
                $(this).find('input[name="tier_price[]"]').val(tierPriceFromMargin(cost, margin)).trigger('change');
            }
        });
    }

    function tierPercentFromPrice($row){
        var cost = tierCostPrice();
        var price = parseFloat($row.find('input[name="tier_price[]"]').val()) || 0;
        $row.find('.tier-percent').val(cost > 0 && price > 0 ? +((price / cost - 1) * 100).toFixed(2) : '');
    }

    $(document).on('input', '.tier-percent', function(){
        var $row = $(this).closest('.tier-row');
        var margin = parseFloat($(this).val());
        var cost = tierCostPrice();
        if(cost > 0 && !isNaN(margin) && margin >= 0){
            $row.find('input[name="tier_price[]"]').val(tierPriceFromMargin(cost, margin)).trigger('change');
        }
    });

    $(document).on('input', '.tier-row input[name="tier_price[]"]', function(){
        tierPercentFromPrice($(this).closest('.tier-row'));
    });

    $('input[name="price"]').on('input change', tierPricesFromPercent);

    // Margins come from the Cost Price, so tier pricing can't be turned on without one. Bound on the box
    // itself, so it runs before the page's own toggle handler and stops it.
    $('input[name="tier_pricing_enabled"]').on('change', function(e){
        if(!this.checked || tierCostPrice() > 0){ return; }
        e.stopPropagation();
        var box = this;
        setTimeout(function(){
            alert('Enter a Cost Price first. Tier margins are worked out from the Cost Price.');
            // Switch it back off through Switchery's button, so the switch looks off too
            var knob = $(box).next('.switchery')[0];
            if(knob){ knob.click(); } else { box.checked = false; }
            $('input[name="price"]').trigger('focus');
        });
    });

    // A mouse wheel over a focused number box changes its value; the page scrolls instead
    $(document).on('wheel', '#choice_form input[type="number"]', function(){
        if(this === document.activeElement){ this.blur(); }
    });

    // Changing a Cost Price that was already set needs a confirmation (it changes every tier price too)
    var savedCostPrice = $('input[name="price"]').val();
    $('input[name="price"]').on('change', function(){
        var now = $(this).val();
        if(savedCostPrice === '' || parseFloat(savedCostPrice) <= 0 || parseFloat(now) === parseFloat(savedCostPrice)){
            savedCostPrice = now;
            return;
        }
        if(confirm('Change the Cost Price from ' + savedCostPrice + ' to ' + (now === '' ? '(empty)' : now) + '?\n\nTier prices worked out from margins change with it.')){
            savedCostPrice = now;
        } else {
            $(this).val(savedCostPrice).trigger('input');
        }
    });

    $('.tier-row').each(function(){
        if(parseFloat($(this).find('input[name="tier_price[]"]').val()) > 0){ tierPercentFromPrice($(this)); }
    });

    // Same rules as ProductController::invalidTierPrices(), checked here so a refused save doesn't lose what was typed
    function tierPricingProblem(){
        var tiers = [], problem = null;
        $('#tier_rows .tier-row').each(function(){
            var min = parseInt($(this).find('input[name="tier_min[]"]').val(), 10) || 0;
            var max = parseInt($(this).find('input[name="tier_max[]"]').val(), 10) || 0;
            var price = parseFloat($(this).find('input[name="tier_price[]"]').val()) || 0;
            if(min <= 0 && max <= 0 && price <= 0){ return; }
            if(min <= 0){ problem = 'every quantity tier needs a Min Qty.'; }
            else if(price <= 0){ problem = 'every quantity tier needs a price above 0 (tier starting at ' + min + ' pcs).'; }
            else if(max > 0 && max < min){ problem = 'the tier starting at ' + min + ' pcs has a Max Qty below its Min Qty.'; }
            if(problem){ return false; }
            tiers.push({min: min, max: max, price: price});
        });
        if(problem){ return problem; }
        if(tiers.length === 0){ return 'tier pricing is on but no tiers were entered. Add a tier or turn tier pricing off.'; }

        tiers.sort(function(a, b){ return a.min - b.min; });
        var moq = Math.max({{ \App\Models\Product::MIN_QUANTITY }}, parseInt($('input[name="min_order_quantity"]').val(), 10) || 0);
        for(var i = 0; i < tiers.length; i++){
            var tier = tiers[i], next = tiers[i + 1];
            if(tier.max > 0 && tier.max < moq){ return 'the tier ending at ' + tier.max + ' pcs is below the minimum order quantity (' + moq + ') and could never be ordered.'; }
            if(!next){
                if(tier.max > 0){ return 'leave Max Qty blank on the last tier, so orders above ' + tier.max + ' pcs keep the tier price.'; }
                continue;
            }
            if(tier.max <= 0 || next.min <= tier.max){ return 'the tiers starting at ' + tier.min + ' and ' + next.min + ' pcs overlap.'; }
            if(next.min > tier.max + 1){ return 'no tier covers ' + (tier.max + 1) + ' to ' + (next.min - 1) + ' pcs.'; }
            if(next.price > tier.price){ return 'the price goes up at ' + next.min + ' pcs. A larger quantity must not cost more per piece.'; }
        }
        return null;
    }

    $('#choice_form').on('submit', function(e){
        if(!$('input[name="tier_pricing_enabled"]').is(':checked')){ return; }
        var problem = tierPricingProblem();
        if(problem){
            e.preventDefault();
            alert('Tier pricing: ' + problem);
            $('#tier_pricing_body')[0].scrollIntoView({block: 'center'});
        }
    });
