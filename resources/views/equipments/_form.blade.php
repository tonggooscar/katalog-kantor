<div class="row g-3">
    <div class="col-12 col-md-4">
        <label for="code" class="form-label">Kode peralatan</label>
        <input
            type="text"
            id="code"
            name="code"
            data-field="code"
            class="form-control"
            placeholder="EQ-001"
            maxlength="50"
            required
        >
        <div class="invalid-feedback" data-error-for="code" hidden></div>
    </div>

    <div class="col-12 col-md-8">
        <label for="name" class="form-label">Nama peralatan</label>
        <input
            type="text"
            id="name"
            name="name"
            data-field="name"
            class="form-control"
            placeholder="Laptop operasional"
            maxlength="150"
            required
        >
        <div class="invalid-feedback" data-error-for="name" hidden></div>
    </div>

    <div class="col-12 col-md-7">
        <label for="category_id" class="form-label">Kategori</label>
        <select id="category_id" name="category_id" data-field="category_id" class="form-select" required>
            <option value="">Pilih kategori</option>
        </select>
        <div class="invalid-feedback" data-error-for="category_id" hidden></div>
    </div>

    <div class="col-12 col-md-5">
        <label for="status" class="form-label">Status</label>
        <select id="status" name="status" data-field="status" class="form-select" required>
            <option value="aktif">Aktif</option>
            <option value="nonaktif">Nonaktif</option>
        </select>
        <div class="invalid-feedback" data-error-for="status" hidden></div>
    </div>
</div>
