// assets/datetime.js
(function () {
    // ตั้งค่า Flatpickr เป็นภาษาไทย + เวลา 24 ชั่วโมง
    const options = {
      enableTime: true,
      time_24hr: true,
      // แสดงแบบอ่านง่ายให้ผู้ใช้ (altInput) แต่ submit เป็นฟอร์แมตที่ MySQL ชอบ
      altInput: true,
      altFormat: "d/m/Y H:i",
      dateFormat: "Y-m-d H:i:S", // ค่านี้จะถูกส่งเข้า PHP/DB
      locale: flatpickr.l10ns.th,
      // ถ้าต้องการ default เป็นเวลาปัจจุบัน + 30 นาที/60 นาที:
      // defaultDate: new Date(Date.now() + 30*60*1000)
    };
  
    const startPicker = flatpickr("#start_at", {
      ...options,
      onChange: function (selectedDates, dateStr) {
        // ถ้าเลือก start แล้ว end ยังว่าง ให้เติม end = start + 1 ชม.
        const endInput = document.querySelector("#end_at");
        const endFp = endInput && endInput._flatpickr;
        if (selectedDates.length && endFp && !endFp.selectedDates.length) {
          const plus1h = new Date(selectedDates[0].getTime() + 60 * 60 * 1000);
          endFp.setDate(plus1h, true); // true = trigger change, ใส่ลง input ด้วย
        }
      },
    });
  
    const endPicker = flatpickr("#end_at", {
      ...options,
      // กันไม่ให้เลือกเวลาจบก่อนเวลาเริ่ม (ถ้าเลือก start แล้ว)
      onOpen: function () {
        const s = startPicker.selectedDates[0];
        if (s) {
          this.set("minDate", s);
        }
      },
    });
  })();
  