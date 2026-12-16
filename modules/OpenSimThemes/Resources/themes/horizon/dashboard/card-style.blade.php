<style>
.hz-board .hz-column{grid-template-columns:repeat(6,minmax(0,1fr));container-type:inline-size}
.hz-board [data-widget]{grid-column:span 6;container-type:inline-size;min-width:0}
.hz-board [data-widget]:not(:has(>section,>dl)){display:none}
.hz-board [data-widget]>:is(section,dl){margin:0!important;height:100%;min-width:0}
.hz-board [data-height="200"]{min-height:200px}
.hz-board [data-height="300"]{min-height:300px}
.hz-board [data-height="400"]{min-height:400px}
.hz-board [data-widget] h2{overflow-wrap:anywhere}
.hz-board [data-corners=square]{--curve:4px}
.hz-board [data-corners=round]{--curve:26px}
.hz-board [data-spacing=compact]{--gap:12px}
.hz-board [data-spacing=roomy]{--gap:30px}
.hz-board [data-spacing=compact]>:is(section,dl){padding-block:12px}
.hz-board [data-spacing=roomy]>:is(section,dl){padding-block:32px}
.hz-board [data-skin=stripe]>:is(section,dl){border-inline-start:5px solid var(--card-accent)}
.hz-board [data-skin=outline]>:is(section,dl){box-shadow:inset 0 0 0 2px var(--card-accent)}
.hz-board [data-skin=tinted]>:is(section,dl){background-color:color-mix(in srgb,var(--card-accent) 11%,var(--paper))}
.hz-board [data-skin=tinted]>.hz-hero{box-shadow:inset 0 -6px var(--card-accent)}
.hz-board .hz-custom i{color:var(--link);margin-right:5px}
.hz-board .hz-custom .btn{white-space:normal;overflow-wrap:anywhere}
@container (min-width: 550px){
    .hz-board [data-size=half]{grid-column:span 3}
}
@container (min-width: 820px){
    .hz-board [data-size=third]{grid-column:span 2}
    .hz-board [data-size=two-thirds]{grid-column:span 4}
}
@container (max-width: 640px){
    .hz-board [data-widget] .hz-stats{grid-template-columns:repeat(2,minmax(0,1fr))}
    .hz-board [data-widget] .hz-hero>div{max-width:none}
    @media(min-width:761px){
        .hz-board [data-widget] .hz-hero .hz-airliner{display:none}
        .hz-board [data-widget] .hz-hero{padding:22px;background:var(--night)}
    }
    .hz-board [data-widget] .hz-hero h1{font-size:30px}
    .hz-board [data-widget] .hz-line{flex-wrap:wrap}
    .hz-board [data-widget] .hz-route{font-size:22px}
    .hz-board [data-widget] .hz-stats div{padding:0 12px}
}
@media(max-width:991px){
    .hz-board .hz-columns [data-widget]{width:100%}
    .hz-board [data-widget][data-height]{min-height:0}
}
</style>
