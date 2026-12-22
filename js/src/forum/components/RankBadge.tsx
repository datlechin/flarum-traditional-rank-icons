import GroupBadge from 'flarum/common/components/GroupBadge';
import Icon from 'flarum/common/components/Icon';
import textContrastClass from 'flarum/common/helpers/textContrastClass';
import classList from 'flarum/common/utils/classList';

/**
 * A group badge that shows the group's name next to its icon.
 */
export default class RankBadge extends GroupBadge {
  view() {
    const { icon, label, color } = this.attrs;

    return (
      <span className={classList('RankBadge', textContrastClass(color))} style={color ? { '--badge-bg': color } : undefined}>
        {!!icon && <Icon name={icon} className="RankBadge-icon" />}
        <span className="RankBadge-label">{label}</span>
      </span>
    );
  }
}
