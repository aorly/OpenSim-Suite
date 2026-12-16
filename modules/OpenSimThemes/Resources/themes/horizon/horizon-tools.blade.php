@if($hzGroups)
    <button type="button" class="hz-icon hz-launch" aria-label="Pilot tools" title="Search pilot tools (Ctrl or ⌘ K)" aria-keyshortcuts="Control+k Meta+k" aria-haspopup="dialog" aria-controls="hz-tools-dialog" onclick="document.getElementById('hz-tools-dialog').showModal()">
        <i class="bi bi-search"></i><span>Pilot tools</span><kbd></kbd>
    </button>
    <dialog id="hz-tools-dialog" aria-labelledby="hz-tool-title">
        <div class="hz-line">
            <h2 id="hz-tool-title">Pilot tools</h2>
            <form method="dialog"><button class="hz-icon" aria-label="Close pilot tools"><i class="bi bi-x-lg"></i></button></form>
        </div>
        <input type="search" class="form-control" aria-label="Search pilot tools" placeholder="Search pilot tools" autofocus>
        <p hidden role="status">No matching tools.</p>
        @foreach($hzGroups as $group=>$tools)
            <section>
                <h3>{{ $group }}</h3>
                <div class="hz-tool-grid">
                    @foreach($tools as $name=>[$title,$icon])
                        <a href="{{ route($name) }}" @if(request()->routeIs($name)) aria-current="page" @endif>
                            <i class="bi bi-{{ $icon }}"></i>{{ $title }}
                        </a>
                    @endforeach
                </div>
            </section>
        @endforeach
    </dialog>
    <script>
    (()=>{
        const box=document.getElementById('hz-tools-dialog'),input=box.querySelector('input');
        document.body.append(box);
        const launcher=document.querySelector('.hz-launch');
        launcher.querySelector('kbd').textContent=/Mac|iPad|iPhone/.test(navigator.platform)?'⌘ K':'Ctrl K';
        document.addEventListener('keydown',e=>{
            if((e.ctrlKey||e.metaKey)&&e.key.toLowerCase()==='k'&&!e.altKey&&!document.querySelector('.offcanvas-lg.show, .modal.show, dialog[open]')){
                e.preventDefault();
                launcher.click();
            }
        });
        input.addEventListener('keydown',e=>{
            if(e.key==='Escape' && !e.isComposing){
                e.preventDefault();
                box.close();
                return;
            }
            if(e.key==='Enter' && !e.isComposing && input.value.trim()){
                e.preventDefault();
                box.querySelector('a:not([hidden])')?.click();
            }
        });
        input.oninput=()=>{
            const query=input.value.trim().toLowerCase();
            box.querySelectorAll('a').forEach(item=>item.hidden=!item.textContent.toLowerCase().includes(query));
            box.querySelectorAll('section').forEach(s=>s.hidden=!s.querySelector('a:not([hidden])'));
            box.querySelector('p').hidden=!!box.querySelector('a:not([hidden])');
        };
        box.addEventListener('close',()=>{input.value='';input.oninput()});
        box.addEventListener('click',e=>{
            const b=box.getBoundingClientRect();
            if(e.clientX<b.left||e.clientX>b.right||e.clientY<b.top||e.clientY>b.bottom) box.close();
        });
    })();
    </script>
@endif
