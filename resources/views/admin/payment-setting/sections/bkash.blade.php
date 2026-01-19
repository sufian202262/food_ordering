<div class="tab-pane fade" id="bkash-setting" role="tabpanel">
    <div class="card">
        <div class="card-body border">
            <form action="{{ route('admin.bkash-setting.update') }}" method="POST" enctype="multipart/form-data">
                @csrf
                @method('PUT')

                <div class="form-group">
                    <label for="">bKash Status</label>
                    <select name="bkash_status" class="select2 form-control">
                        <option @selected(@$paymentGateway['bkash_status'] == 1) value="1">Active</option>
                        <option @selected(@$paymentGateway['bkash_status'] == 0) value="0">Inactive</option>
                    </select>
                </div>

                <div class="form-group">
                    <label>bKash Logo</label>
                    <div class="image-preview bkash-preview">
                        <label for="bkash-image-upload" id="bkash-image-label">Choose File</label>
                        <input type="file" name="bkash_logo" id="bkash-image-upload" />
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
        $('.bkash-preview').css({
            'background-image': 'url({{ @$paymentGateway["bkash_logo"] }})',
            'background-size': 'cover',
            'background-position': 'center center',
            'min-height': '150px',
            'border': '1px dashed #ddd'
        })
    })
</script>
@endpush
