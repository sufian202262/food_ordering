<div class="tab-pane fade" id="nagad-setting" role="tabpanel">
    <div class="card">
        <div class="card-body border">
            <form action="{{ route('admin.nagad-setting.update') }}" method="POST" enctype="multipart/form-data">
                @csrf
                @method('PUT')

                <div class="form-group">
                    <label for="">Nagad Status</label>
                    <select name="nagad_status" class="select2 form-control">
                        <option @selected(@$paymentGateway['nagad_status'] == 1) value="1">Active</option>
                        <option @selected(@$paymentGateway['nagad_status'] == 0) value="0">Inactive</option>
                    </select>
                </div>

                <div class="form-group">
                    <label>Nagad Logo</label>
                    <div class="image-preview nagad-preview">
                        <label for="nagad-image-upload" id="nagad-image-label">Choose File</label>
                        <input type="file" name="nagad_logo" id="nagad-image-upload" />
                    </div>
                </div>

                <button type="submit" class="btn btn-primary">Save</button>
            </form>
        </div>
    </div>
</div>
@push('scripts')
<script>
    $(document).ready(function(){
        $('.nagad-preview').css({
            'background-image': 'url({{ @$paymentGateway["nagad_logo"] }})',
            'background-size': 'cover',
            'background-position': 'center center',
            'min-height': '150px',
            'border': '1px dashed #ddd'
        })
    })
</script>
@endpush
