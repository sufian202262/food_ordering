<div class="tab-pane fade" id="bank-setting" role="tabpanel">
    <div class="card">
        <div class="card-body border">
            <form action="{{ route('admin.bank-setting.update') }}" method="POST" enctype="multipart/form-data">
                @csrf
                @method('PUT')

                <div class="form-group">
                    <label for="">Bank Transfer Status</label>
                    <select name="bank_status" class="select2 form-control">
                        <option @selected(@$paymentGateway['bank_status'] == 1) value="1">Active</option>
                        <option @selected(@$paymentGateway['bank_status'] == 0) value="0">Inactive</option>
                    </select>
                </div>

                <div class="form-group">
                    <label>Bank Transfer Logo</label>
                    <div class="image-preview bank-preview">
                        <label for="bank-image-upload" id="bank-image-label">Choose File</label>
                        <input type="file" name="bank_logo" id="bank-image-upload" />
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
        $('.bank-preview').css({
            'background-image': 'url({{ @$paymentGateway["bank_logo"] }})',
            'background-size': 'cover',
            'background-position': 'center center',
            'min-height': '150px',
            'border': '1px dashed #ddd'
        })
    })
</script>
@endpush
