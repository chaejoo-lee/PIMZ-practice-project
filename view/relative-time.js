const $ = window.jQuery;

function formatAge(timestamp, now) {
  var minutes = Math.floor((now - timestamp) / 60000);
  if (minutes < 1) return "방금 전";
  if (minutes < 60) return minutes + "분 전";

  var hours = Math.floor(minutes / 60);
  if (hours < 24) return hours + "시간 전";
  return Math.floor(hours / 24) + "일 전";
}

export function setRelativeTime(element, createdAt) {
  if (!element || !createdAt) return;
  var value = createdAt.trim().replace(" ", "T");
  // DB timestamps without a time zone use Korea Standard Time.
  if (/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}(:\d{2}(\.\d+)?)?$/.test(value)) {
    value += "+09:00";
  }
  var timestamp = Date.parse(value);
  if (!Number.isFinite(timestamp)) return;

  $(element)
    .attr({
      datetime: new Date(timestamp).toISOString(),
      title: createdAt,
      "data-relative-time": "",
    })
    .text(formatAge(timestamp, Date.now()));
}

window.setInterval(function () {
  var now = Date.now();
  $("time[data-relative-time][datetime]").each(function () {
    var $time = $(this);
    var label = formatAge(Date.parse($time.attr("datetime")), now);
    if ($time.text() !== label) $time.text(label);
  });
}, 30000);
