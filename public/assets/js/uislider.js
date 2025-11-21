$('#mySlider').slider({
    range: true,
    min: 10,
    max: 999,
    values: [200, 500],
    slide: function (event, ui) {
        $("#price").val("$" + ui.values[0] + " - $" + ui.values[1]);
    }
});

$("#price").val("₹" + $("#mySlider").slider("values", 0) +
    " - ₹" + $("#mySlider").slider("values", 1));


const RangeSlider = class {

    constructor(id) {
        const minEL = $(id).data('mininput');
        const maxEL = $(id).data('maxinput');
        const display = $(id).data('display');
        const min = parseInt($(id).data('min'));
        const max = parseInt($(id).data('max'));



        $(id).slider({
            range: true,
            min:min,
            max:max,
            values: [ parseInt($(minEL).val()), parseInt($(maxEL).val())],
            slide: (event, ui) => {

                $(display).text("₹" + ui.values[0] + " - ₹" + ui.values[1]);

                $(minEL).val(ui.values[0])
                $(maxEL).val(ui.values[1])
            }
        });
        $(display).text("₹" + $(id).slider("values", 0) +
            " - ₹" + $(id).slider("values", 1));
    }


};

new RangeSlider("#price-slider");